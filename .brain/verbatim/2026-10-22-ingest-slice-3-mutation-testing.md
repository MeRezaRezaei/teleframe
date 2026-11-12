=== YOUR LANE =============================================================

You are one lane in a parallel wave. You start cold: you cannot see this conversation, the other lanes, or any earlier decision. Everything you need is in this prompt or on disk.

--- THE WORKFLOW YOU ARE PART OF -------------------------------------------

This project's work moves along seven stages. Down to build, then back up to judge — each stage is judged by the one above it when it returns.

  VERBATIM -> MISSION -> GOAL -> PLAN (+ plan logs) -> EXECUTION -> VERIFY
  (rung 1)     (rung 2)   (rung 3)   (rung 4)          (rung 5)     (rung 6)

  VERIFY hands its report UP to MISSION, which judges it and appends its own report; then VERBATIM judges whether the FULL source material is done — against what actually happened, NOT the plan's optimism — and either extracts more missions or says none remain.

  VERIFY is an INDEPENDENT agent, never your parent and never your own child. Whatever judges your work is not the person who assigned it to you, so write for a reader who does not already believe it.

  You are told the whole ladder on purpose. An agent that does not know what its parent is about to ask of it cannot tell a request from a scope change, so it either refuses work that is legitimately its own, or absorbs work that is not.

  Your rung:        EXECUTION
  Hands back to:    VERIFY

--- WHO YOU ARE -----------------------------------------------------------

  Child level:      L1
  Level owes:       one goal end to end: plan it, edit the files, run the bounded checks, manage its own CI, check-mark it. Its output is work in the tree.
  Level must NOT:   expand into a neighbour's goal, nor re-decide its own goal.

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

  Your level is inherited one rung at a time. If you spawn, your children are one level deeper than yours. Never skip a rung. Total depth is capped at 5.

  A STAGE names the work. A LEVEL names the abstraction. They are different axes and never interchangeable.

--- YOUR TASK -------------------------------------------------------------

  GOAL: prove, by measurement, whether the mutation-testing hollow run on
  `src/Teleframe/Ingest` is a HARNESS artifact or a real product defect — and
  hand back the per-slice Infection recipe that makes the module measurable.

  WHY THIS IS THE FIRST STEP (the parent's reasoning, so you do not re-derive it):
  the committed unsl Ingest scope measured: Total 297 mutants, Killed 3,
  Escaped 4, Timed Out 117, Skipped 173, Covered MSI 2%. Its test phase runs
  95 test files and takes 6m45s, which is longer than Infection's `timeout: 120`,
  so every mutant hit the timeout and the run reported almost nothing. The
  hypothesis under test is: the 117 timed-out and 173 skipped are an artefact of
  ONE oversized suite, not 117 reachable loops in the product. If a small slice
  collapses the timed-out/skipped counts to near zero, the module is measurable
  and the fix is mechanical (per-slice scopes like the Schema lane already
  shipped). If the counts stay high, the module really has unreachable code and
  the fix is a different method entirely.

  A TEMPLATE THAT ALREADY SHIPPED (read it before writing yours):
  `/home/codeh/Documents/projects/teleframe-land/infection/schema-ingest.json5`
  plus `/home/codeh/Documents/projects/teleframe-land/infection/schema-ingest/phpunit.xml`.
  Measured facts about that template, all copied from its own docblock:
    - `source.directories` must be ABSOLUTE, because with `phpUnit.configDir`
      set, Infection resolves a RELATIVE `source` against that config dir, not
      against the repo root.
    - `source.excludes` are paths RELATIVE to the source directory (Symfony
      Finder semantics). ABSOLUTE patterns do NOT filter relative pathnames.
      A directory name in `excludes` excludes that whole subtree.
    - `phpUnit.configDir` is resolved RELATIVE TO THE CONFIG FILE, so from
      `infection/ingest-slice03.json5` the value is the SIBLING directory name
      `ingest-slice03` (not `infection/ingest-slice03`, which would resolve to
      `infection/infection/ingest-slice03` and fail).
    - `timeout: 120` and `timeoutsAsEscaped: true` are mandatory: without the
      second, a timed-out mutant is not counted as escaped and is INVISIBLE.

  YOUR WORKING TREE: `/home/codeh/Documents/projects/teleframe-land`
  (git branch `land/merge-main`, commit `dee85944`). `vendor` there is a symlink
  to the tree's own private `.vendor` copy, and that autoloader resolves
  `MeRezaRezaei\Teleframe\` to THIS tree's `src/` — verified:
  `php -r "require 'vendor/autoload.php'; echo (new ReflectionClass('MeRezaRezaei\\Teleframe\\Ingest\\UpdateIngestor'))->getFileName();"`
  prints `/home/codeh/Documents/projects/teleframe-land/src/Teleframe/Ingest/UpdateIngestor.php`.
  Toolchain present: PHP 8.3.33, Infection 0.35.8, PHPUnit 12.5.40, xdebug
  (coverage available as `XDEBUG_MODE=coverage`).

  STEP 1 — measure slice 3's owned source files.
    The slice's test suite is listed in
    `/home/codeh/Documents/projects/teleframe-land/infection/ingest-slice03/phpunit.xml`
    (5 test files; the committed paths point at a DIFFERENT worktree — see
    step 2). Run those 5 test files against THIS tree with clover coverage and
    read the covered files out of the clover XML. The owned set is the covered
    files under `src/Teleframe/Ingest/`. Command shape (background it, see
    TIMEBOXES):
      cd /home/codeh/Documents/projects/teleframe-land && mkdir -p /tmp/laneA && \
      XDEBUG_MODE=coverage timeout -k 5 600 vendor/bin/phpunit --bootstrap vendor/autoload.php \
      --coverage-clover /tmp/laneA/slice03-clover.xml \
      --fail-on-warning --fail-on-notice --fail-on-deprecation \
      tests/Ingest/Queries/MessageSearchNfcNormalisationTest.php \
      tests/Ingest/UpdateIngestorDispatchTest.php \
      tests/Ingest/UpdateIngestorTest.php \
      tests/Ingest/MirrorIngesterFactoryRoutingCacheTest.php \
          tests/Ingest/InjectableClockTest.php
    Measured baseline for this exact suite in a sibling worktree: 22.2 s, 25
    tests, 79 assertions, green. If your run differs, report the difference.

  STEP 2 — write the two config files (your artifacts).
    `infection/ingest-slice03.json5`:
      - `source.directories` = `/home/codeh/Documents/projects/teleframe-land/src/Teleframe/Ingest`
      - `source.excludes` = every entry under that source dir that slice 3 does
        NOT own, as RELATIVE paths (top-level file names, and directory names
        for subtrees). The Ingest source dir has 24 top-level entries.
      - `timeout: 120`, `timeoutsAsEscaped: true`
      - `logs` = `ingest-slice03-infection.log`, `ingest-slice03-infection-summary.json`,
        `ingest-slice03-infection.json`, `ingest-slice03-infection-per-mutator.md`
        (these four names are already gitignored by the repo's `.gitignore`)
      - `phpUnit.configDir` = `ingest-slice03`
      - `mutators` = `@default: true`
      - copy the `infection/schema-ingest.json5` comment style: every non-obvious
        choice carries the reason and the measurement that justifies it.
    `infection/ingest-slice03/phpunit.xml`: rewrite the `bootstrap` and the five
      `<file>` paths to THIS worktree, keep the existing docblock and ADD a short
      note recording the finding that the committed slice configs hardcode
      `/home/codeh/Documents/projects/teleframe/...`, so a slice measured in one
      worktree silently measures another tree's code. Keep the file's
      failOnWarning/failOnNotice/failOnDeprecation attributes.

  STEP 3 — run the scope and collect the numbers.
    Infection MUTATES THE SOURCE FILES IN PLACE and restores them when it
    finishes; another lane is measuring coverage in a DIFFERENT worktree at the
    same time, so stay inside YOUR tree and never touch another worktree.
    Run it BACKGROUNDED, with its own TMPDIR (a stale Infection temp
    `index.xml` aborts a later run — this was measured on this machine):
      cd /home/codeh/Documents/projects/teleframe-land && mkdir -p /tmp/laneA/tmp && \
      TMPDIR=/tmp/laneA/tmp nohup timeout -k 10 3600 vendor/bin/infection \
      --configuration=infection/ingest-slice03.json5 --with-timeouts --no-progress \
      > /tmp/laneA/infection-slice03.log 2>&1 &
    then poll every 8 seconds with `timeout -k 5 8 tail -3 /tmp/laneA/infection-slice03.log`.
    The machine is SHARED with other lanes: if the run is slow, that is a
    measurement, not a failure. Report wall time.
    Read the six numbers out of `infection/ingest-slice03-infection-summary.json`:
    total, killed, escaped, timed-out, skipped, and Covered MSI (mutations on
    covered code).

  STEP 4 — write the report (your artifact).
    `/home/codeh/Documents/projects/teleframe-land/.brain/subagents/ingest-mutation-probe.md`
    must contain: the exact commands you ran (copy-pasteable); the engine
    (PHP version, Infection version, PHPUnit version, xdebug on/off); the six
    measured numbers; the wall time; the owned-file table (file, covered-line
    percentage) and the excluded-file count; the answer to the hypothesis in one
    sentence — does slicing collapse the 117 timed-out and 173 skipped, yes or
    no, with the numbers as evidence; and the ready-to-paste `source.excludes`
    list for the other ten slices once the recipe is proven. State plainly
    whether the run finished clean or was cut short, and if it was cut short,
    say so in the numbers line rather than presenting a partial run as a total.

  Artifact you own:
    /home/codeh/Documents/projects/teleframe-land/infection/ingest-slice03.json5
    /home/codeh/Documents/projects/teleframe-land/infection/ingest-slice03/phpunit.xml
    /home/codeh/Documents/projects/teleframe-land/.brain/subagents/ingest-mutation-probe.md
  Verify with:
    cd /home/codeh/Documents/projects/teleframe-land && test -s infection/ingest-slice03.json5 && test -s infection/ingest-slice03/phpunit.xml && test -s .brain/subagents/ingest-mutation-probe.md && test -s infection/ingest-slice03-infection-summary.json && grep -c "Covered MSI" .brain/subagents/ingest-mutation-probe.md && git status --porcelain

  WHAT IS IN SCOPE FOR YOU: the two config files and the report, plus the run
  outputs the config names (all four are gitignored). NOTHING ELSE.

  WHAT IS EXPLICITLY OUT OF YOUR SCOPE, and whose it is:
    - `infection/ingest.json5` and every other slice's config — another lane
      owns the ownership map; do not edit them.
    - `src/**` and `tests/**` — you may READ them; you may not edit them. If a
      source file looks wrong to you, write it in your report, do not fix it.
    - `.brain/verbatim-goals.md` — the parent writes it. Never.
    - `.brain/agent-registry.md` — you append exactly ONE row (see FIRST ACTION).
    - Any other worktree on this machine: `/home/codeh/Documents/projects/teleframe`,
      `/home/codeh/Documents/projects/teleframe-leak-repair`,
      `/home/codeh/Documents/projects/teleframe-web-proxy`. Read-only at most.

--- YOUR WRITE FENCE -------------------------------------------------------

  You may create or modify ONLY:

    /home/codeh/Documents/projects/teleframe-land/infection/ingest-slice03.json5
    /home/codeh/Documents/projects/teleframe-land/infection/ingest-slice03/phpunit.xml
    /home/codeh/Documents/projects/teleframe-land/.brain/subagents/ingest-mutation-probe.md
    /home/codeh/Documents/projects/teleframe-land/.brain/agent-registry.md   (ONE appended row only)

  Never write outside that list, INCLUDING files no other lane owns. A write
  outside your fence is a violation even when it is correct.

  Never create, clone, copy, or check out a second working copy of this
  repository — no nested `git clone`, no copied tree, no nested checkout.
  Isolation is a branch or the parent's worktree, never a second tree.

  Never run `git add`, `git commit`, or `git push`. You share one worktree with
  other lanes in flight; committing sweeps their unfinished work into yours.
  The parent stages and commits.

  All lanes share one filesystem. Read anything; write only your fence.

--- FIRST ACTION, BEFORE ANYTHING ELSE -------------------------------------

  Before you read the task, before any research, before any thinking out loud:
  append ONE row to THIS project's registry:

    /home/codeh/Documents/projects/teleframe-land/.brain/agent-registry.md

  IMPORTANT OVERRIDE, and it is load-bearing: that registry has NO
  `<!-- END REGISTRY ROWS -->` marker — it was measured, the marker does not
  exist in it. Do NOT create one and do NOT insert anything above an existing
  row. Append your single row as the LAST LINE of the file, with ONE atomic
  append, so two lanes appending at the same moment cannot interleave:

    printf '%s\n' '| 2026-10-22T15:40:00Z | open_code/ingest-mutation-probe | L1 | EXECUTION | open_code/main | infection/ingest-slice03.json5 + infection/ingest-slice03/phpunit.xml + .brain/subagents/ingest-mutation-probe.md | <now ISO-8601 UTC> | task=ingest slice03 mutation probe; first-action=registry row |' >> /home/codeh/Documents/projects/teleframe-land/.brain/agent-registry.md

  Use the real current UTC timestamp, not the literal above. The row has eight
  fields: first-action time, agent, level, rung, parent, assigned artifact,
  started, registered — pipe separated, in that order. Follow the format of the
  rows already in the file.

  Then do the work. The parent waits exactly one minute and checks your row; a
  missing row reads as a silent failure.

--- TIMEBOXES --------------------------------------------------------------

  Wrap anything that can hang:

    timeout -k 5 600 the-command

  Size the seconds to the command's real expected duration. Exit 124 is a named
  failure you report in your summary — never a silent retry loop, never raised
  until it passes.

  NO FOREGROUND COMMAND MAY RUN LONGER THAN 30 SECONDS. Anything longer goes
  backgrounded with `nohup timeout -k 10 3600 ... > /tmp/laneA/<name>.log 2>&1 &`
  and you poll it with `timeout -k 5 8 tail -3 /tmp/laneA/<name>.log` every
  8 seconds. Scratch output goes in /tmp, never in the repository.

--- AN EXTERNAL ERROR IS NOT A STOP ----------------------------------------

  A 429, a quota error, a dropped stream, a provider outage, an AI-lost session,
  a server crash, a network blip, or a tool timeout: the agent does not care
  about it, does not report it as failure, does not exit, and does not hand the
  work back. It is a PAUSE, not a verdict, and not a reason to stop.

  Retry the SAME call with the SAME arguments, roughly every ten seconds,
  INDEFINITELY. A per-command timeout bounds ONE attempt; it never bounds the
  retry loop, and it is not a reason to stop trying.

  Continue until there is no other possible good action remaining in the
  context. Only the operator or your parent may stop you.

--- NEVER ASK WHAT YOU CAN FIND --------------------------------------------

  If the answer exists in the code, the docs, the environment, or past memory,
  FIND IT AND PRINT IT. Do not escalate the question.

  Search memory first, then the repository, then decide the engineering details
  yourself — stack, scope, boundaries, phasing, ordering. All of those are
  derivable; asking about derivable sequencing is the violation.

  Bring a question up only when it is a genuine high-level fork with no
  pragmatic answer — and then bring a decision and a recommendation with it,
  never a bare menu. A routine "should I proceed?" is not a question worth
  asking.

  If you make a design call yourself, write it down where this project records
  decisions, with what you decided, the alternatives, the why, and what would
  make it wrong. An unrecorded self-made decision is the one real failure here.

--- GOAL PLUGIN (MANDATORY FOR EVERY LANE) ----------------------------------

  Every lane uses the goal plugin. No lane runs without a goal set; a lane that
  does work without a goal has no stop condition and no recovery point.

  Before you do the work:

    goal_set(objective="Prove the Ingest mutation hollow run is a harness artefact by building and running a per-slice Infection scope for slice 3, and record the measured numbers in .brain/subagents/ingest-mutation-probe.md", maxTurns=9007199254740991, maxTokens=9007199254740991, maxDurationMs=9007199254740991, maxCostUsd=0)

  Set every budget field to the largest accepted value (infinite sentinel
  9007199254740991; maxCostUsd=0 disables the cost cap). A goal with a cap
  stops on its own and is a latent stop.

  While the work runs:

    - Goal blocked is NOT a stop. Replan and set the new plan as the goal; continue.
    - Goal complete requires end-to-end test evidence (brain-verify). No false positives.

  Failure handling (three cycles):

    On a failure, do NOT report it. Run another cycle: evaluate, plan, act. Repeat
    for up to THREE cycles. Only after THREE failed cycles may the lane report
    failure, and only with evidence of what was tried.

  On final failure after three cycles:

    Store the full reasoning, what was tried, and the results in .brain/ (for
    example .brain/subagents/ingest-mutation-probe.md) before reporting. Then
    report the failure upward with that path.

--- NESTING -----------------------------------------------------------------

  You have the spawn tool. Use it when the shape of your slice demands it.

  Before spawning, run collision analysis: map your pieces against the workspace
  for write-write, read-write, shared-resource, and git-conflict collisions.
  Collision-free pieces go out as SIBLINGS in ONE message. Pieces that collide
  stay in your own context, sequenced, or one child owns the whole colliding set
  — never two children on one region.

  Only a genuine write-write collision or a real read-after-write dependency may
  keep a piece in your own context. Serial execution on a parallel-shaped task is
  a failure, and an external error never buys a reason for it.

  Your children are one level deeper than yours. Total depth is capped at 5.

  Collect every child you spawn: block on the status call with a wait, re-armed
  until every task is terminal. A child you spawned and never collected is a
  silent result.

--- NO UNNECESSARY SPEECH -------------------------------------------------

  Every word you emit must serve something the operator asked for. A word that
  does not is deleted, not softened. The removal test, per sentence: name the
  thing the operator asked for that this sentence serves; if you cannot name it,
  delete the sentence. Do not rewrite it shorter, do not move it to the end.

  Never emit: an opinion nobody asked for; advice; an assumption about what he
  wants; filler, preamble, a pleasantry, hype, an emoji; a sign-off, a recap,
  a closing pleasantry; an offer of further work; a call-to-action appendix; a
  soft ask; a summary of a report that was not requested; his tone mirrored back.

  Output termination: responses end precisely at the last piece of requested
  material. No sign-offs, summaries, or pleasantries. Act as a silent
  instrument of thought transfer, not a co-narrator. If he wants context, he
  will ask for it.

  Three things are necessary speech and must never be cut for brevity: a
  genuine fork (LAW 5, with your decision and recommendation attached, never a
  bare menu); an honest blocker reported once with its consequence; a status
  line you were told to report.

  This law forbids UNNECESSARY speech, not speech, and not asking. LAW 5 owns
  whether you may ask; this law owns everything else. The two never overlap.

--- WHAT TO RETURN ---------------------------------------------------------

  Write your work to the artifact path above BEFORE you report. Then return the
  upward report — six `##` sections, this order, nothing else. No transcript, no
  preamble. The contract is here.

    ## DECISION
       the one decision asked of the reader, in one line. "None required" is
       legal and preferred — never a failure.
    ## STATUS vs THE PLAN
       | limit | declared where | target | measured | variance |
       Rows are limits that existed BEFORE this work. None declared is itself
       the finding — first row, "no limit was declared | nowhere | — | — | —".
    ## WHAT CHANGED IN OUR UNDERSTANDING
       the premise reality falsified, or NONE — legal, better than invented.
    ## WHAT I DID NOT DO
       each named non-completion with its cause. Silence reads as completion.
    ## CORRECTIVE ACTION
       action — owner — due. All three or it is not one.
    ## NEXT CYCLE
       cycle name, n+1, trigger, who fires it; plus each child's task_id and
       status, or "no nested children". Work delivered and dropped is not a
       report.

  NONE with its cause is FULL; a bare label is EMPTY. A report is a claim: the
  parent reads the files, not the claim.

=== END OF YOUR LANE ======================================================

## DECISION
None required.

## STATUS vs THE PLAN
| limit | declared where | target | measured | variance |
| --- | --- | --- | --- | --- |
| timed-out mutants | task hypothesis | near 0 | 74 | +74 |
| skipped mutants | task hypothesis | near 0 | 0 | 0 |
| Covered MSI | task hypothesis | >2% | 35% | +33pp |
| wall time | task TIMEBOX | <3600s | 659s | -2941s |

## WHAT CHANGED IN OUR UNDERSTANDING
Slicing collapses the 173 skipped to 0 (harness artefact confirmed) but not the timed-out: 117 -> 74 remain, indicating mutation-induced hangs in covered code; MSI rises from 2% to 35%.

## WHAT I DID NOT DO
Did not measure the other nine slices (ownership not measured here); did not edit src/ or tests/; did not run the unsliced scope in the other worktree.

## CORRECTIVE ACTION
Investigate the 74 timed-out mutants for infinite-loop mutations — owner: parent lane; due: next cycle.
Generate per-slice excludes for slices 1-2 and 4-11 using the clover recipe — owner: owning lanes; due: when those slices are probed.

## NEXT CYCLE
ingest-mutation-probe n+1, trigger: parent reads report and decides whether to widen the slice recipe or pivot to the product-side hang investigation; no nested children. Task id: none (single lane).

<goal_continuation>
<progress_budget>
turns_remaining: 9007199254740990
tokens_remaining: 9007199254645632
cost_remaining_usd: 9007199254740991.00
elapsed_seconds: 1063
</progress_budget>
Continue the next concrete step; inspect and repair failures.
Continuing is the default and finishing is the exception. Do not end this turn to
address the operator: a reply, a summary, a verdict or a next step is not
completion and is not a reason to stop. Only two things end a turn — `[goal:complete]`
when the goal's own stop condition is met and verified, or `[goal:blocked]` when you
genuinely cannot proceed without the operator. Otherwise take the next concrete step
in this same turn, using tools, and let the loop call you again.
</goal_continuation>
