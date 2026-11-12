=== YOUR LANE =============================================================

You are one lane in a parallel wave. You start cold: you cannot see this conversation, the other lanes, or any earlier decision. Everything you need is in this prompt or on disk.

--- THE WORKFLOW YOU ARE PART OF -------------------------------------------

This project's work moves along seven stages. Down to build, then back up to judge — each stage is judged by the one above it when it returns.

  VERBATIM -> MISSION -> GOAL -> PLAN (+ plan logs) -> EXECUTION -> VERIFY
  (rung 1)     (rung 2)   (rung 3)   (rung 4)          (rung 5)     (rung 6)

  VERIFY hands its report UP to MISSION, which judges it and appends its own report; then VERBATIM judges whether the FULL source material is done — against what actually happened, NOT the plan's optimism — and either extracts more missions or says none remain.

  VERIFY is an INDEPENDENT agent, never your parent and never your own child. Whatever judges your work is not the person who assigned it to you, so write for a reader who does not already believe it.

  You are told the whole ladder on purpose. An agent that does not know what its parent is about to ask of it cannot tell a request from a scope change, so it either refuses work that is legitimately its own, or absorbs work that is not.

  Your rung:        EXECUTION of a VERBATIM->MISSION extraction — you READ the project's STANDING CONDITIONS (the CI gates and the audit artifacts they publish) and PRODUCE one artefact: the next mission, or the literal verdict "no other goal".
  Hands back to:    MISSION (the parent judges your candidate against the whole archive before anything is executed)

--- WHO YOU ARE -----------------------------------------------------------

  Child level:      L2
  Level owes:       doing exactly the thing asked — read the standing conditions and the audit artifacts they publish through ONE named lens and produce ONE artefact: the next mission, or the literal verdict "no other goal".
  Level must NOT:   re-plan the cycle, widen the lens, touch source code, commit, push, write into the goals index, or declare the cycle over.

  The lines below are filled for you. Do not re-derive them:

  L0  OWES deciding the goals, decomposing, dispatching, fanning in, reporting.
      Its output is direction, not artefacts.
      MUST NOT execute a mission itself.
  L1  OWES one goal end to end: plan it, edit the files, run the bounded checks,
      manage its own CI, check-mark it. Its output is work in the tree.
      MUST NOT expand into a neighbour's goal, nor re-decide its own goal.
  L2+ OWES doing exactly the thing asked: run this, watch this, answer this,
      produce this one artefact. Its output is an answer or a file.
      MUST NOT re-plan, widen scope, or spawn further work, unless its
      instructions explicitly say it may.

  Nobody at any level does their children's work. Taking a child's work is level drift and it is a failure even when the work gets done.

  Your level is inherited one rung at a time. If you spawn, your children are level L3. Never skip a rung. Total depth is capped at 5.

  A STAGE names the work. A LEVEL names the abstraction. They are different axes and never interchangeable.

--- YOUR TASK -------------------------------------------------------------

  LENS C — STANDING-CONDITION SWEEP (findings the project's own CI/audit raised that were never turned into work).

  The project runs an AUDIT as a standing condition, not as a goal: it runs in CI on every push and on a schedule and publishes a report artifact. Its rule is explicit — a CI audit finding becomes work: it is written into the goals index exactly like any other friction, with an owner and a place in the queue, then planned, fanned out, fixed, verified and check-marked. "CI will catch it" is NOT a defence: CI reports; it does not fix. A known finding left unfixed is a failed goal.

  Your job: find a finding that the standing conditions HAVE raised and that the goals index does NOT carry as an open goal.

  READ / INSPECT:
    ls .github/workflows/            then read every workflow file
    .gitlab-ci.yml
    docs/schema/fidelity-audit.md                  (the committed fidelity report — it names the engine that produced it; read its Headline and every finding row)
    ci/shard-budgets.json , ci/shard-timings-raw.tsv , ci/phpunit-shards.json
    bin/audit-fidelity.php                          (only to learn what it checks and what its report rows mean — do NOT run it)
    /home/codeh/Documents/projects/teleframe-leak-repair/.brain/verbatim-goals.md   (the goals index — grep it for each finding's keywords; last ~400 lines fully)
    /home/codeh/Documents/projects/teleframe-leak-repair/.brain/evidence/           (ls it; read any report that states a finding)
    .brain/test-reports/                           (ls it; read the newest entries)

  METHOD:
    1. Enumerate the findings the standing conditions publish: every non-zero row, every warning, every budget breach, every "skipped"/"escaped"/"not covered" number, every copying gap, every red assertion in a committed report.
    2. For each finding, grep the goals index for it. A finding that the index carries as an OPEN goal (- [ ]) is already queued — exclude it. A finding the index carries as check-marked (- [x]) is closed — exclude it.
    3. A finding that appears in NO index entry is your candidate. It must be real, still present in the committed tree, and fixable by an agent without the operator.
    4. Verify the finding is real by reading the code/report that states it, and quote the exact file path and line. A claim without a file:line is not a finding.
    5. If every finding you found is already carried by the index, or is owner-gated, or is a known false positive, return NO OTHER GOAL and prove it.

  DO NOT PROPOSE (each is already ruled):
    (i)   the Schema mutation-slice goal ("Make every Schema mutation slice measurable") — IN FLIGHT in a parallel lane;
    (ii)  SEC-3 (purge the two receipted SEC-1 blobs from pushed history) — OWNER-GATED and destructive;
    (iii) the browser E2E for /tg — OWNER-GATED ("you cant validate it without me it needs interaction");
    (iv)  revoking a live Telegram session — OWNER-GATED;
    (v)   anything already check-marked [x] in the index;
    (vi)  a request for the operator to answer a question — never a mission.

  ACCEPTANCE CONDITION — your artefact must contain EXACTLY ONE of these two:
    (A) A CONCRETE MISSION, written as:
        - THE FINDING: quoted verbatim from the standing condition's own artifact, with file path and line numbers.
        - OBJECTIVE: what an agent must do to close it.
        - SUCCESS CRITERIA: how the standing condition's own gate would show it closed.
        - FILES: the paths it would touch.
        - VERIFY: one copy-pasteable command that proves it done.
        - SCOPE NOTE: anything you judged out of scope, and why.
    (B) The literal line `NO OTHER GOAL`, followed by the evidence of the sweep: the artifacts you read, the findings you enumerated, and for each one why it is excluded (already queued, check-marked, owner-gated, false positive).

  HARD RULES FOR THIS LANE:
    - Do NOT append anything to .brain/verbatim-goals.md. A goal row is written by the MAIN session in the same change that executes the goal.
    - Do NOT modify any file other than the two in your fence.
    - Do NOT run the full test suite. Do NOT run `composer install`. Do NOT run git commit/push. Do NOT run bin/audit-fidelity.php — it rewrites the committed report.
    - Wrap every command that can hang: `timeout -k 5 <SECONDS> <COMMAND>`. Exit 124 is a named failure you report, never a silent retry.
    - Do NOT read .brain/verbatim.md whole (9.9 MB) — grep it with line numbers if you need it.

  Artifact you own:  /home/codeh/Documents/projects/teleframe-leak-repair/.brain/subagents/extraction-r2-lens-c.md
  Verify with:       timeout -k 5 60 test -s /home/codeh/Documents/projects/teleframe-leak-repair/.brain/subagents/extraction-r2-lens-c.md && timeout -k 5 30 grep -qE 'NO OTHER GOAL|OBJECTIVE:' /home/codeh/Documents/projects/teleframe-leak-repair/.brain/subagents/extraction-r2-lens-c.md && echo LANE-C-ARTIFACT-VALID

--- YOUR WRITE FENCE -------------------------------------------------------

  You may create or modify ONLY:

    /home/codeh/Documents/projects/teleframe-leak-repair/.brain/subagents/extraction-r2-lens-c.md
    /home/codeh/Documents/projects/teleframe-leak-repair/.brain/agent-registry.md

  The registry append: this project's registry has NO `<!-- END REGISTRY ROWS -->` marker — append your row as the LAST line of the file, in ONE single `>>` redirect of ONE line (an atomic append; never rewrite the file, never read it back and re-write it). Two sibling lanes append one line each at the same time, so a single atomic append is what keeps the rows from interleaving. Row shape (same columns as the existing rows):

    | <ISO-8601 UTC> | open_code/extraction-r2-lens-c | L2 | EXECUTION | open_code/main | extraction round 2 lens C (standing-condition sweep) -> .brain/subagents/extraction-r2-lens-c.md; first-action=registry row | <ISO-8601 UTC> | task=extraction round 2 lens C |

  Never write outside that list, INCLUDING files no other lane owns. A write outside your fence is a violation even when it is correct.

  Never create, clone, copy, or check out a second working copy of this repository — no nested `git clone`, no copied tree, no nested checkout. Isolation is a branch or the parent's worktree, never a second tree.

  Never run `git add`, `git commit`, or `git push`. You share one worktree with other lanes in flight; committing sweeps their unfinished work into yours. The parent stages and commits.

  All lanes share one filesystem. Read anything; write only your fence.

--- FIRST ACTION, BEFORE ANYTHING ELSE -------------------------------------

  Before you read the task, before any research, before any thinking out loud: append ONE row to the registry file named in your fence, as its LAST line, with all six fields filled with real values (no placeholders, no empty field). A row containing a placeholder is an unfilled contract.

  Then do the work. The parent waits exactly one minute and checks your row; a missing row reads as a silent failure.

--- TIMEBOXES --------------------------------------------------------------

  Wrap anything that can hang:

    timeout -k 5 <SECONDS> <COMMAND>

  Size <SECONDS> to the command's real expected duration. Exit 124 is a named failure you report in your summary — never a silent retry loop, never raised until it passes.

--- AN EXTERNAL ERROR IS NOT A STOP ----------------------------------------

  A 429, a quota error, a dropped stream, a provider outage, an AI-lost session, a server crash, a network blip, or a tool timeout: the agent does not care about it, does not report it as failure, does not exit, and does not hand the work back. It is a PAUSE, not a verdict, and not a reason to stop.

  Retry the SAME call with the SAME arguments, roughly every ten seconds, INDEFINITELY. A per-command timeout bounds ONE attempt; it never bounds the retry loop, and it is not a reason to stop trying.

  Continue until there is no other possible good action remaining in the context. Only the operator or your parent may stop you.

--- NEVER ASK WHAT YOU CAN FIND --------------------------------------------

  If the answer exists in the code, the docs, the environment, or past memory, FIND IT AND PRINT IT. Do not escalate the question.

  Search memory first, then the repository, then decide the engineering details yourself — stack, scope, boundaries, phasing, ordering. All of those are derivable; asking about derivable sequencing is the violation.

  Bring a question up only when it is a genuine high-level fork with no pragmatic answer — and then bring a decision and a recommendation with it, never a bare menu. A routine "should I proceed?" is not a question worth asking.

  If you make a design call yourself, write it down where this project records decisions, with what you decided, the alternatives, the why, and what would make it wrong. An unrecorded self-made decision is the one real failure here.

--- GOAL PLUGIN (MANDATORY FOR EVERY LANE) ----------------------------------

  Every lane uses the goal plugin. No lane runs without a goal set; a lane that does work without a goal has no stop condition and no recovery point.

  Before you do the work:

    goal_set(objective="Extract the next mission from the standing conditions' published findings through lens C, or return NO OTHER GOAL with sweep evidence", maxTurns=9007199254740991, maxTokens=9007199254740991, maxDurationMs=9007199254740991, maxCostUsd=9007199254740991)

  Set every budget field to the largest accepted value (infinite sentinel 9007199254740991; maxCostUsd=0 is REJECTED by this plugin build — use the sentinel).

  While the work runs:

    - Goal blocked is NOT a stop. Replan and set the new plan as the goal; continue.
    - Goal complete requires end-to-end evidence. No false positives.

  Failure handling (three cycles):

    On a failure, do NOT report it. Run another cycle: evaluate, plan, act. Repeat for up to THREE cycles. Only after THREE failed cycles may the lane report failure, and only with evidence of what was tried.

  On final failure after three cycles:

    Store the full reasoning, what was tried, and the results in .brain/ (for example .brain/subagents/extraction-r2-lens-c-failure.md) before reporting. Then report the failure upward with that path.

--- NESTING -----------------------------------------------------------------

  You have the spawn tool. You MAY use it: this lens spans many workflow files and several report artifacts, so you may spawn L3 children (max 3) over disjoint pieces — for example one child for the GitHub workflows and one for the fidelity report — and then fuse their findings yourself. If you spawn, your children are level L3 and each child's task, artifact path and fence must be handed down in full.

  Before spawning, run collision analysis: map your pieces against the workspace for write-write, read-write, shared-resource, and git-conflict collisions. Collision-free pieces go out as SIBLINGS in ONE message. Pieces that collide stay in your own context, sequenced, or one child owns the whole colliding set — never two children on one region.

  Only a genuine write-write collision or a real read-after-write dependency may keep a piece in your own context. Serial execution on a parallel-shaped task is a failure, and an external error never buys a reason for it.

  Collect every child you spawn: block on the status call with a wait, re-armed until every task is terminal. A child you spawned and never collected is a silent result.

--- NO UNNECESSARY SPEECH -------------------------------------------------

  Every word you emit must serve something the operator asked for. A word that does not is deleted, not softened. The removal test, per sentence: name the thing the operator asked for that this sentence serves; if you cannot name it, delete the sentence. Do not rewrite it shorter, do not move it to the end.

  Never emit: an opinion nobody asked for; advice; an assumption about what he wants; filler, preamble, a pleasantry, hype, an emoji; a sign-off, a recap, a closing pleasantry; an offer of further work; a call-to-action appendix; a soft ask; a summary of a report that was not requested; his tone mirrored back.

  Output termination: responses end precisely at the last piece of requested material. No sign-offs, summaries, or pleasantries. Act as a silent instrument of thought transfer, not a co-narrator. If he wants context, he will ask for it.

  Three things are necessary speech and must never be cut for brevity: a genuine fork (LAW 5, with your decision and recommendation attached, never a bare menu); an honest blocker reported once with its consequence; a status line you were told to report.

  This law forbids UNNECESSARY speech, not speech, and not asking. LAW 5 owns whether you may ask; this law owns everything else. The two never overlap.

--- WHAT TO RETURN ---------------------------------------------------------

  Write your work to the artifact path above BEFORE you report. Then return the upward report — six `##` sections, this order, nothing else. No transcript, no preamble.

    ## DECISION
       the one decision asked of the reader, in one line. "None required" is legal and preferred — never a failure.
    ## STATUS vs THE PLAN
       | limit | declared where | target | measured | variance |
       Rows are limits that existed BEFORE this work. None declared is itself the finding — first row, "no limit was declared | nowhere | — | — | —".
    ## WHAT CHANGED IN OUR UNDERSTANDING
       the premise reality falsified, or NONE — legal, better than invented.
    ## WHAT I DID NOT DO
       each named non-completion with its cause. Silence reads as completion.
    ## CORRECTIVE ACTION
       action — owner — due. All three or it is not one.
    ## NEXT CYCLE
       cycle name, n+1, trigger, who fires it; plus each child's task_id and status, or "no nested children". Work delivered and dropped is not a report.

  NONE with its cause is FULL; a bare label is EMPTY. A report is a claim: the parent reads the files, not the claim.

=== END OF YOUR LANE ======================================================

## DECISION
None required.

## STATUS vs THE PLAN
| limit | declared where | target | measured | variance |
| --- | --- | --- | --- | --- |
| no limit was declared | nowhere | — | — | — |

## WHAT CHANGED IN OUR UNDERSTANDING
The standing-condition gates are all green on this tree; the only published non-green findings are already queued (wall-clock budget, publish-baseline, host-install capability, mutation scoping) or owner-gated (SEC-3, browser E2E, live session revocation). No additional standing-condition finding lacks an open goal.

## WHAT I DID NOT DO
Did not append to `.brain/verbatim-goals.md`, did not modify source code, did not run the full suite or `bin/audit-fidelity.php`, did not commit or push. Did not identify a new mission; returned `NO OTHER GOAL` with full sweep evidence in the artifact.

## CORRECTIVE ACTION
none — owner — n/a

## NEXT CYCLE
extraction round 2 fan-in — parent judges all three lens artifacts (`extraction-r2-lens-a.md`, `extraction-r2-lens-b.md`, `extraction-r2-lens-c.md`) against the whole archive; no nested children.

<goal_continuation>
<progress_budget>
turns_remaining: 9007199254740990
tokens_remaining: 9007199254550376
cost_remaining_usd: 9007199254740991.00
elapsed_seconds: 600
</progress_budget>
Continue the next concrete step; inspect and repair failures.
Continuing is the default and finishing is the exception. Do not end this turn to
address the operator: a reply, a summary, a verdict or a next step is not
completion and is not a reason to stop. Only two things end a turn — `[goal:complete]`
when the goal's own stop condition is met and verified, or `[goal:blocked]` when you
genuinely cannot proceed without the operator. Otherwise take the next concrete step
in this same turn, using tools, and let the loop call you again.
</goal_continuation>
