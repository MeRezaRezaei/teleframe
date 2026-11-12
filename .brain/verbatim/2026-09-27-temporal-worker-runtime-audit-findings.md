READ-ONLY AUDIT SLICE 2 of 6 — WORKER RUNTIME: TemporalWorker, WorkflowTypeCatalog, bin/teleframe-worker, LaravelWorkerBindings, ACKNOWLEDGED_UNSERVED.

YOUR LEVEL: L1. You own exactly ONE slice, end to end. You do not own any other slice, do not re-plan the overall audit, and do not expand into neighbouring slices' files. You MAY spawn your own nested subagents (you then act as L2, they as L3) if a sub-part is parallel-shaped; nesting depth must stay <= 5.

REPO: /home/me/Documents/projects/teleframe (git repo, HEAD = 7df504d7).

READ-ONLY ABSOLUTE RULE: this is a read-only audit. You MUST NOT create, edit, delete, move, rename, stage, commit, checkout, restore, stash or generate any file. No `git add`, `git commit`, `git checkout`, `git stash`, `git restore`, no formatter runs, no scratch files inside the repo. The ONLY working-tree modification is ` M AGENTS.md` — leave it exactly as it is.

COMMAND DISCIPLINE (hard rule): every shell command must be bounded: `timeout -k 5 <secs> <cmd>`, with <secs> sized to the real expected duration (5-20s for greps/reads, 30-60s for git log/show on a few files). Exit code 124 is a NAMED FAILURE you report — never silently retry it in a loop. NEVER run the test suite, `vendor/bin/phpunit`, or `composer verify` — reason from source and history only.

NEVER-ASK RULE (hard rule): if an answer exists in the code, docs, or git history, you must find it and print it. Do not ask the parent or the user anything. Do not propose next steps. Report a real blocker only if the repo is unreadable.

SCOPE — these files, plus any doc section that describes the worker:
- src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php
- src/Teleframe/Store/Schedules/Worker/TemporalWorker.php
- src/Teleframe/Store/Schedules/Worker/LaravelWorkerBindings.php
- src/Teleframe/Store/Schedules/Worker/ContainerResolver.php
- bin/teleframe-worker
- grep the whole repo (bounded) for: ACKNOWLEDGED_UNSERVED, unserved, teleframe-worker, TemporalWorker, WorkflowTypeCatalog.
- Relevant docs/ pages and src/ docblocks that make claims about the worker, its registered types, its CLI options, or unserved-workflow handling.

QUESTIONS TO ANSWER, each with file:line evidence:
1. Produce the EXACT list of workflow types the worker registers, each with file:line. Then the EXACT list of activity types, each with file:line.
2. Does a runnable worker exist? Cite bin/teleframe-worker and the worker class: what does it boot, and what does an operator have to supply (task queue, address, etc.)?
3. Which workflow/activity types are NOT registered or NOT served? Is that gap honestly disclosed IN CODE (e.g. an ACKNOWLEDGED_UNSERVED list) and IN DOCS? Cite both sides. If ACKNOWLEDGED_UNSERVED is empty, state that explicitly and explain what replaced it.
4. Enumerate the real CLI options/flags the worker accepts: flag -> actual effect, with file:line. Then find every doc/docblock sentence claiming a DIFFERENT, unsupported, or wrongly-named option. A documented flag the binary does not accept is a HIGH finding.
5. Find every doc/docblock sentence that OVERSTATES worker coverage (claims it serves types it does not register) or UNDERSTATES it (claims a type is unserved when the worker does serve it).
6. Find every doc/docblock sentence claiming NO runtime worker exists, or that workers must be hand-wired, when bin/teleframe-worker + TemporalWorker provide one.
7. Check ContainerResolver / LaravelWorkerBindings for a binding list vs the catalog list: any drift between what is bound and what is registered?

WHAT COUNTS AS A FINDING: only a substantive contradiction between a written claim and what the code does. Categories: (a) claiming no runtime worker exists when one does; (b) overstating or understating which workflow/activity types are registered/served; (c) naming a workflow the worker does not implement or register; (d) documenting a CLI option the worker does not accept, or describing an accepted option wrongly. Do NOT report wording nits, style, or merely-undocumented details. Severity: HIGH = operator guidance, guarantee or capability failure; MEDIUM = concrete factual contradiction; LOW = informational. Finding nothing in a category is a REQUIRED result — say so explicitly.

You are one of six parallel siblings. Other siblings own the schedule arming seams, the individual workflow/activity bodies, the TstoreCommand, history validation, and a residual sweep. Do NOT investigate their scope — if you suspect a problem there, put it in NOTES with a citation and move on.

REQUIRED OUTPUT — return exactly this structure as your final message, no preamble:
1. `FINDINGS` — numbered; for each: severity; documentation `path:line`; the verbatim claim (short quote); what the code actually does with `path:line`; the required change. If none: `FINDINGS: none (examined N claim-sites)`.
2. `WORKER REGISTRATION TABLE` — one row per type: type | implemented (path:line) | bound (path:line) | registered (path:line) | cited in docs (path:line or "none").
3. `WHAT I CHECKED AND FOUND CLEAN` — bulleted, each with `path:line`.
4. `NOTES` — anything ambiguous, with citations. No questions, no recommendations.
State N = total claim-sites examined. Cite every factual assertion with path:line.
