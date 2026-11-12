# Verbatim Goal Anchoring

*The user's raw words are the fixed point of the work. Context windows,
notes, and memories are adjusted copies of it — the verbatim is the original.*

## What the user's workflow is

1. The user produces **raw log text** for a project — what they think, said,
   or want; dense, one detail after another, unpolished.
2. Whenever they hand you raw text, store the **full verbatim** in the repo,
   always in docs: `docs/verbatim.md` — an ARCHIVE: every verbatim is
   appended WHOLE as its own dated block (dated snapshot copies in
   `docs/verbatim/YYYY-MM-DD-<slug>.md`), never rolling "latest-only", never
   overwriting older ones. Only fix spelling. Never paraphrase, compress,
   restructure, or "clean up for readability." (user rule 2026-09-24,
   eighth: "the ai should keep trak of verbatim i am giving it each time it
   must store it and index it")
3. **Index every verbatim on arrival** — date + slug + one line of what it
   was about — so the agent always knows the archive's size and order. The
   archive is the map of the user's mind up to now; a new verbatim gets its
   indexed entry the moment it arrives (user rule 2026-09-24, eighth).
4. **Meaning lives only in the verbatim.** The goal of the system is found by
   reading the verbatim — not by reading notes about it. And not by reading
   only the LAST verbatim: at goal time read ALL verbatims until now, end to
   end, raw — the last one may be just "continue"; the whole archive
   together makes sense against what is inside the project (user rule
   2026-09-24, eighth: "when it wants to make sure about goals it must read
   all verbatims until now not only the last one not only a brif of it all
   raw texts from me until that moment").
5. One AI round **cannot cover the whole verbatim**. Work proceeds in chunks
   against it, tracked in a coverage ledger, and each goal extracted from it
   is written down in the goals index file (`docs/verbatim-goals.md`) —
   check marked when done, the next one appended (user rule 2026-09-21).
   The goal plugin is never used for these: it holds ONE static **infinite**
   goal (the anti-stop guard), and the FIRST action of any session is to
   check the plugin and put that infinite static goal if it is missing
   (user rule 2026-09-21).
5. The verbatim is for the **main agent** (the one controlling the rest).
   Subagents usually never need it; they get derived tasks and interfaces.

## Invariants (never broken)

- **The FIRST action is the startup gate: the goal plugin must hold the
  infinite static goal.** Before anything else — before re-reading, before
  waves — check the goal plugin (`get_goal`/`goal_status`). It MUST return
  the ONE static infinite goal (the anti-stop guard). If it is missing,
  different, or was completed/cleared, put it now; the agent must ALWAYS
  hold it, because it is what prevents the agent from stopping (user rule
  2026-09-21: "the first thing it must do is testing if there is a goal in
  goal plugin and it must be the one that i said it must be static goal that
  prevent agent from stopping ... the agent must always put the infinite
  static goal").
- **The stop condition is NOT in the plugin goal.** It is checked inside
  this skill's docs logic and the index of verbatim goals
  (`docs/verbatim-goals.md`): continue doing the skill, and in time the end
  condition is observed there — then stop (user rule 2026-09-21: the stop
  conditions get checked in our internal documentation and index of verbatim
  goals; the goal is just saying the condition of stop is inside the skill
  docs logic).
- **The full verbatim is always in docs.** If the user gives raw text and
  there is no `docs/verbatim.md`, create it before doing anything else.
- **Only spelling changes.** If you must annotate, add clearly-marked
  `[main-agent note]` blockquotes; never edit the user's words.
- **Store + index on arrival; read ALL at goal time.** Every verbatim the
  user gives is stored raw and indexed the moment it arrives. Whenever the
  agent makes sure about goals — compaction/resume, goal completion /
  next-goal extraction, the double check — it reads ALL raw verbatims until
  that moment, end to end (never only the last, never only a brief). Derived
  artifacts (mission plans, index entries, coverage rulings, reports) are
  INGESTIONS of the verbatim — partial by construction, never a substitute:
  "verbatims are what is inside my mind and they are not ingested into the
  rest of things like mission plan etc" (user rule 2026-09-24, eighth).
- **Never summarize the verbatim into the goal.** The goal is quoted from the
  verbatim or points at it. Your summary is only ever a pointer to the fixed
  point, never a replacement.
- **The main agent re-reads ALL verbatims after EVERY context compaction.**
  On compaction, a recollected goal drifts; the verbatim archive does not
  (and the last block alone may be only "continue" — read the archive).
- **A goal completed is a check mark, not a stop.** The verbatim is not a
  single goal — it is a chain of goals. When the current goal's criteria are
  met, check mark it off in the goals index file, re-read the verbatim,
  extract the next goal into the index file, and continue. Goals are never
  static: they are re-derived from the verbatim at every boundary
  (compaction AND completion) — but they are tracked in the index FILE
  (`docs/verbatim-goals.md`); the goal plugin holds ONE static infinite goal
  for the whole cycle (user rule 2026-09-21: write down a goal in the index
  of goals file, check mark them after doing one, extract the next to the
  same file, and the agent goal plugin system should only have a static goal
  of continuing the cycle until three subagents one after the other ran for
  extracting a new goal from the verbatim and all return "there is no other
  goal").

## The compaction protocol (mandatory, in this order)

Whenever a context compaction happens — or a session starts/resumes mid-goal:

0. **Run the startup gate first:** check the goal plugin and make sure the
   ONE static infinite goal is present (put it again if it was completed or
   cleared). Nothing else starts before this (user rule 2026-09-21).
1. **Re-read ALL verbatims end to end** — the full raw archive (every dated
   block / session in `docs/verbatim.md`), never only the last one, never
   only a brief (the last verbatim may be only "continue"; the meaning is in
   the whole archive against project reality — user rule 2026-09-24,
   eighth). This is the anchor. Do not
   resume from your recollection of the goal.
2. **Re-derive the goal from the verbatim**, adjusted with *what has happened
   until now*: the wave ledger, git log/status, Nowledge Mem checkpoints for
   this goal, and any user feedback since. Next goal state = (verbatim
   intent) + (reality so far).
3. **Re-anchor the goals index file** (`docs/verbatim-goals.md`): make sure
   the current extracted goal is present as an entry (append it if it is
   not), success criteria restated in the verbatim's own terms, its check
   mark accurate. The goal plugin's static infinite goal stays as it was put
   — it is not re-derived per goal (user rule 2026-09-21).
4. **Check the coverage ledger** (below): continue from the next uncovered,
   goal-relevant chunk — not from wherever the conversation last happened to
   be.
5. Only then resume dispatching waves.

If no verbatim exists for this project yet, derive the goal from the user's
latest words and note in the ledger that the verbatim is missing, so the user
can supply it.

## The completion protocol — goal chaining, do not stop

The user's rule, verbatim (2026-09-20): *"when one goal is done you should
not stop it the verbatim contains the next goal you should only change the
goal and continue."*

A goal reaching its success criteria is a **boundary**, exactly like a
compaction — the verbatim must be re-read and the goal re-derived:

1. **Check mark the finished goal off in the goals index file
   (`docs/verbatim-goals.md`)** with real evidence (checks run, files
   changed, rulings). The entry stays in place, marked `[x]`. Do NOT
   complete the plugin goal — it is the static **infinite** anti-stop guard
   and completes only when the docs logic + the index say the end condition
   is met (user rule 2026-09-21).
2. **Re-read ALL verbatims end to end** — the full raw archive, every
   session/block, not only the last one (it may say only "continue") and not
   only a brief (user rule 2026-09-24, eighth). Do not decide "this is all
   done" from your recollection; the user's later words may already contain
   the next goal.
3. Derive the next goal — **verbatim + the facts you encountered while doing
   the last goal** (changed reality, gained knowledge, newly actionable
   chunks). The goal is DYNAMIC, never a static "continue the cycle":
   `next goal = (verbatim intent) + (reality so far)`. Pick the newest
   directive in the verbatim, or the highest-value `remaining` chunk in
   `docs/verbatim-coverage.md` that the verbatim implies, adjusted by what
   has happened so far (ledger, git log, NM checkpoints).
4. **Append the extracted goal to `docs/verbatim-goals.md`** as a new
   unchecked entry (objective from the verbatim's own words, success
   criteria in the verbatim's own terms). If the extraction returns "no
   other goal", treat it as ONE empty pass — only THREE consecutive empty
   passes close the cycle (user rule 2026-09-20).
5. **Re-assert the infinite static goal** in the plugin (if it was cleared or
   completed, put it again) and continue working. The plugin keeps the static
   infinite goal (the anti-stop guard); the dynamic per-goal tracking lives
   in the index file; the stop condition is checked in this skill's docs
   logic + the index file (user rule 2026-09-21).
6. **At the THREE-consecutive-empty gate — deliver the BRIEF management
   report and WAIT (MANDATORY, user rule 2026-09-24).** When three
   consecutive empty passes have accumulated, do NOT close silently: run the
   `brief-management-report` skill (one line per extracted goal — done is a
   check mark; a NOT-done goal gets a one-or-two-sentence blocker line ONLY
   when something is blocking; then "your move" choices), show it to the
   user, and stop. The user decides: hand the next verbatim (capture it
   whole, append the next goal, continue — this continues for ever), ask
   about a blocker (answer, then continue per the answer), or confirm close.
   Only a user-confirmed close ends the chain.

   > **OVERRIDDEN BY LAW 6 (user rule 2026-09-27) — this is NO LONGER a stop.**
   > "no other goal" three times running is a **PIVOT, not a park**. Before
   > delivering the report and waiting, do this instead:
   > 1. **Re-read the whole archive** — "no other goal" from a shallow read is a
   >    finding about the read, not about the project. A goal buried in an old
   >    verbatim is still a goal.
   > 2. **Hunt the project's highest-potential friction** and FIX it, as a
   >    mission, with the same machinery: plan it, write it into the goals index,
   >    pre-extract the work tree, fan the wave out, verify through CI, check-mark
   >    it. Candidates: failing/dead code paths, stale docs contradicting the
   >    code, a gate that cannot fire, a silently rotting workflow, duplicated
   >    logic, an untested critical path, a TODO that outgrew its issue.
   > 3. **Rank by blast radius x likelihood x cheapness** and take the WORST one,
   >    not the first-found.
   > 4. Only when the friction hunt is **genuinely exhausted** — no goal, no
   >    friction, nothing derivable — is the report above delivered, and even then
   >    it reports FINDINGS, not a request for the next instruction.
   >
> **The invariant: the loop must never terminate because the operator went
> quiet.** Silence is not consent to stop; under LAW 4 it is a command to
> work. Full text: the master skill's operating doctrine at
> `multi-parallel-nested-subagent-goal-driven-development/references/operating-doctrine.md`
> (repo-relative from this skill's directory:
> `../multi-parallel-nested-subagent-goal-driven-development/references/operating-doctrine.md`)
> — LAW 6.

## The full cycle — and the only real end (dynamic goals, user rule 2026-09-20)

The user's own command, verbatim: *"set the first dynamic goal of verbatim
and continue until no other goal is extractable from verbatim in fact you
must do a full cycle then after reaching each goal find the next goal from
reading verbatim and the facts you encountered when you did last goal and
make the new goal and continue until the verbatim full vision has happened
proven end to end verified."*

- **Why verbatim exists at all:** so the AI does not lose track of what it
  must do — the way a human keeps referencing the actual philosophy of what
  they are doing. The verbatim is the reference; goals are dynamic
  re-derivations from it.
- **Dynamic goals live in the index file; the plugin goal is static (user
  rule 2026-09-21).** Every entry in `docs/verbatim-goals.md` must name a
  concrete slice of the verbatim's vision + the reality it now faces — a
  non-goal ("just continue the cycle") is never an acceptable entry. The
   goal plugin's ONE infinite static goal — running the cycle until three
   subagents one after the other extract no next goal — is the anti-stop
   guard, not a substitute for real entries, and its stop condition is read
   from the docs logic + the index file.
- **The end is only achievable after a double check:** what the verbatim says
  compared to what the reality of the new achievements is — double checked,
  working, verified end to end. Not "the goal's checklist passed"; the
  verbatim's claims must match the verified reality.
- **Details surface progressively.** The user writes ALL the details of the
  project in the verbatim, from their mind — which is why the whole verbatim
  can't be implemented in one pass. Early on, only the MILESTONES are
  actionable; focus on them (that is correct). As the project progresses and
  things happen, the details the user wrote "show themselves" — they start to
  make sense against the situation and become actionable.
- **A "full goal" means the details too.** When a milestone is reached, the
  cycle's next goals keep extracting the details the verbatim promised and
  implement them in code as well — not just the milestone surface.
- **The cycle ends only when:** the agent can extract NO new details from the
  verbatim AND all milestones are solved, with the double check above done
  for the whole vision. Then report the completed chain — do not go silent.
- **The end condition is a GATE, not a close (user rule 2026-09-24).** When
  the three consecutive empty extractions happen, the chain does not close by
  itself: the agent delivers the BRIEF management report
  (`brief-management-report` — one line per goal, done = a check mark,
  blockers in 1–2 sentences, "your move") and WAITS for the user's decision.
  The user hands the next verbatim → the cycle reopens and continues for
  ever; the user confirms → close. The report is a recurring checkpoint
  across the chain of verbatims, never a terminal essay.

## The mission layer — the verbatim is a mission source (user rule 2026-09-23)

The user treats the verbatim as a MISSION: it does not contain the full guide
to the goal, but as long as the full guide can be extracted from it, extract
missions from the verbatim, plan them, and do them:

- **A mission is an extracted goal with a MISSION PLAN.** Every entry in the
  goals index file (`docs/verbatim-goals.md`) carries: the verbatim slice it
  comes from, the mission objective, the concrete steps PLANNED, the steps
  DONE (check marks), and HOW they were done (evidence) — plus the comparison
  of all three against the mission itself and against the overall goal from
  the verbatim.
- **The comparison runs at every boundary** (user rule 2026-09-23:
  "continusly compare what is planned what is done how it done it and
  compare it to the goal and mission"): each fan-in, each check-off, each
  next-mission extraction — planned vs done vs how-done, checked against the
  mission and the goal. Drift is recorded in the entry with a ruling.
- **Continue until no mission can be extracted from the verbatim after
  THREE runs** (user rule 2026-09-23: "continue until no mission can be
  extarcted from verbatim after three run"). This is the same
three-consecutive-empty-extraction stop rule, restated in mission
   language: run THREE consecutive extraction fan-out rounds — each round
   launching the extraction subagents IN ONE STEP, in parallel (12th
   verbatim); only when every subagent in all three rounds returns "no
   other goal" is the mission source exhausted.
- **Nothing else changes:** missions are tracked in the same index file, the
  plugin holds the same one static infinite anti-stop goal, and the final
  management report is still extracted-vs-completed — now also showing how
  each mission's plan compared to what was done. No renames, no file moves,
  no plugin-semantic changes.

## The final report — a management report, kept as files (user rule 2026-09-20)

The cycle does not just end with "done" — it ends with a **management
report**. The user's rule, verbatim: *"the report should have a files in one
hand with extracted and completed goals of a verbatim"*.

- **The report is files, not chat.** One side: the goals EXTRACTED from the
  verbatim (planned). The other side: the goals COMPLETED (what actually got
  built). The report carries both, side by side — and this IS the goals
  index file (`docs/verbatim-goals.md`, user rule 2026-09-21), maintained
  live through the cycle: every extracted goal appended, every completed
  goal check marked. At cycle end it becomes the extracted-vs-completed half
  of the management report.
- **The "verbatim is done" test is THREE failed extractions.** A verbatim is
  done when a subagent ran THREE times to extract the next goal and could
  not. One empty pass is not enough to conclude — three independent
  extraction attempts, all empty, is what closes the cycle. (user rule: *"a
  verbatim is done when ai ran three times as subagent to extract next goal
  and i could not"*).
- **Gap analysis is part of the report.** The extracted (planned) goals are
  compared against how the reality of making things actually went — finds
  the gaps between what we planned to do and what actually happened. (user
  rule: *"the goals extracted therefore should be compared to how the
  reality of making things in real world has done and finds the gaps from
  what we planned to do and what actually happened"*).
- **The two benefits:** (1) after every goal is marked done, the final
  report is the FULL brief — all that has been done, all that has been
  planned, and the gaps; (2) some gaps in a project are inevitable, but the
  rest have already been addressed — the report makes both visible. (user
  rule: *"leaving some gaps in project is inevitable but the rest has
  already addressed so this is the exact way that lets me give my verbatim
  and the ai do it in full and give me useful report"*).
- **Deliverable shape:** `docs/verbatim-report.md` (or
  `docs/verbatim/<slug>-report.md`): extracted-goals table, completed-goals
  table, extraction attempts (three failed = done), and the gaps section —
  all quoted to the verbatim.

## The delivered report is the BRIEF management report (user rule 2026-09-24)

The report that RETURNS to the user is brief — the concept is the
well-established management report (plan vs what has been done; findable in
management practice and the npx-skills catalog), borrowed WITHOUT installing
a generic management skill (the user forbade it: "i cant risk saying add
managment skills since it may change behavoiur of the ai the way it should
not"). Rules:

- **Two gates only** — the report returns to the user ONLY at: (1) the
  moment three rounds of goal extraction failed (three consecutive empty
  passes), or (2) something is blocking that the verbatim did not speak
  about, or said ambiguously. Outside these two gates the report does not
  go to the user; the index file is the live record.
- **Very brief shape** — one line per extracted goal: what the goal is, and
  whether it is done. Done is a check mark — that is all that matters. A
  NOT-done goal gets a one-or-two-sentence blocker line ONLY when something
  is blocking; the verbatim's silence/ambiguity about it is named.
- **Then WAIT** — the report ends with "your move" and the agent stops until
  the user decides or asks about it more. The reason (user rule 2026-09-24):
  "i want to say my next verbatim i need the mamangemt report to be bable to
  say that so" — the user can only hand a good next verbatim if the report
  can say the real state. This continues for ever.

## The coverage ledger (one round cannot cover the verbatim)

Because the verbatim is dense and too big for one round, track coverage
separately from the conversation:

- **Where:** `docs/verbatim-coverage.md`, plus a `nowledge_mem_save`/`update`
  memory (unit_type `plan`/`event`, label `verbatim:<project>`).
- **Shape:** a table of verbatim chunks → status (`done` / `in-progress` /
  `remaining` / `deferred`) + the ruling (why deferred/obsolete).
- **Update:** at every wave fan-in, before compaction, and at every
  session/resume. The main agent maintains it; subagents don't.
- **Drive the next round from it:** next goal = highest-value `remaining`
  chunk the verbatim implies, adjusted by what happened. Reality may reorder
  or obsolete chunks — record the ruling in the ledger, then move on.
- **Deferred ≠ forgotten:** a chunk marked `deferred` keeps its reasoning
  attached, so future rounds can legitimately reopen it.

## Make sure about the PROJECT too — the other half of "make sure about goals" (user rule 2026-09-21)

Reading the raw verbatims is only ONE half of making sure about goals. The
other half is the thing the verbatims are talking ABOUT.

- **Memory is not the project.** A context bundle, a Nowledge Mem recall, or a
  previous session's summary is a *copy* — possibly stale, possibly about a
  version of the project that no longer exists. It can never stand in for
  having read the project.
- **Read the project BEFORE the first extraction.** Before any goal is
  extracted from the verbatim, before any mission is decomposed, and before
  any extraction subagent is dispatched, read the project: its structure, its
  entry points, and its state files — `docs/verbatim.md`,
  `docs/verbatim-goals.md`, the coverage ledger, and `git log`.
- **The test is EXISTS vs ASSUMES.** You are oriented when you can say what
  already **EXISTS** in the code and what the verbatim **ASSUMES** about it.
  The verbatim was written against the author's mental model, which drifts;
  the drift is where the real goals live. A verbatim whose assumptions all
  hold yields no new goals — and you cannot know that without having read the
  project.
- **Extraction against an unread project is FABRICATION.** Without the project
  in hand, an "extracted goal" is a plausible invention, not a finding.
  Never invent the current reality you were asked to compare the verbatim
  against.
- **Re-read on every resume and after every compaction.** Orientation decays
  exactly like meaning does. A remembered project is as lossy as a remembered
  verbatim, and both must be re-read at the boundary.
- **Cite project evidence inside every extracted goal.** `file:line` or a
  commit hash for the claim that grounds the goal — so the next reader can
  check the goal against the code instead of trusting it.
- **Extraction subagents inherit the rule.** Hand the extractor the archive
  AND the project facts it needs; the exception that lets an extractor read
  the verbatim in full does NOT let it extract from an unread project.

## Reading rights

| Who | Reads the verbatim? | Gets instead |
|---|---|---|
| main agent | **always** on compaction/resume/goal-completion — the FULL raw archive (ALL verbatims, end to end, not only the last); on demand otherwise | the verbatim archive itself (user rule 2026-09-24, eighth) |
| subagents | only the excerpt the main agent pastes (never the whole doc) | self-contained task + interfaces + the quoted chunk |
| next-goal extractor (exception) | the FULL raw archive + index — the next goal may live in an OLDER verbatim while the last one says only "continue" | full archive path + index + goals index + reality facts |
| Nowledge Mem | the coverage ledger + extracted decision summaries | pointers to `docs/verbatim.md` |

Copying a chunk into a subagent prompt is fine — reference `docs/verbatim.md`
by path, quote the exact segment, and say what to do with it. Never tell a
subagent "go read the verbatim" wholesale — EXCEPT the next-goal extractor,
which must be handed the complete raw archive + index (user rule 2026-09-24,
eighth).

## Anti-patterns (do NOT)

- ❌ Paraphrasing or summarizing the user's raw text before storing it.
- ❌ Rolling the archive "latest-only" or overwriting older verbatims — every
  verbatim is stored whole and indexed on arrival; the archive is cumulative
  (user rule 2026-09-24, eighth).
- ❌ Reading only the LAST verbatim or only a brief/summary when making sure
  about goals — read ALL raw verbatims until now, end to end; the last one
  may be only "continue" (user rule 2026-09-24, eighth).
- ❌ Extracting goals from the verbatim while the PROJECT has not been read —
  the other half of "make sure about goals": memory is not the project, so
  read the structure, entry points, state files, and `git log` first, until
  you can say what EXISTS vs what the verbatim ASSUMES; extracting against an
  unread project is fabrication, and every goal cites its project evidence
  (user rule 2026-09-21).
- ❌ Substituting derived artifacts (mission plan, goals-index entry,
  coverage ruling, report) for the raw verbatims — they are ingestions,
  partial by construction; the verbatims are the user's mind and are not
  ingested into the derived docs (user rule 2026-09-24, eighth).
- ❌ Trimming parts you "don't understand yet" — that is where the goal hides.
- ❌ Resuming after compaction from memory instead of re-reading the verbatim.
- ❌ Letting a subagent (or the conversation's accident) define the goal.
- ❌ Treating your notes about the verbatim as the source of truth.
- ❌ Forgetting the coverage ledger — without it, each round restarts at zero.
- ❌ Stopping when the current goal's criteria are met — the verbatim already
  contains the next goal; check mark the finished goal and extract the next
  into the index file, then continue (user rules 2026-09-20 + 2026-09-21).
  Completion is a check-mark boundary, like a compaction.
- ❌ Goal-swapping the plugin per goal (setting each dynamic verbatim goal
  into the goal system) — the plugin holds ONE static infinite goal, put once
  (and re-asserted at boundaries); dynamic goals live in
  `docs/verbatim-goals.md`, written down, check marked, next one appended
  (user rule 2026-09-21).
- ❌ Starting work without the startup gate — the first action is to check the
  goal plugin and put the infinite static goal; and the stop condition is
  never read off that goal, it is checked in the skill docs logic + the index
  file (user rule 2026-09-21).
- ❌ Writing a non-goal ("just continue the cycle") into the index file —
  entries must be dynamic, re-derived from verbatim + last-round facts, and
  the cycle's end is only real after the double check: verbatim says vs
  verified reality, working end to end, AND three consecutive empty
  extractions (user rules 2026-09-20 + 2026-09-21).
- ❌ Declaring the whole vision done when only milestones are — the details
  the user wrote surface progressively and must be extracted in full and
  implemented in code before the cycle can end.
- ❌ Treating a mission as a static one-shot task without plan and
  comparison — every mission gets a mission plan, and planned-vs-done-vs-how
  is compared against the mission and the goal at every boundary (user rule
  2026-09-23).
- ❌ Delivering the management report to the user OUTSIDE the two gates (3×
  failed extraction; unspoken/ambiguous blocker), or continuing past it
  without the user's decision — the report ends with "your move" and WAITS;
  the chain continues for ever only through the user's next verbatim (user
  rule 2026-09-24).
- ❌ Making the delivered report long — one line per goal, done = a check
  mark, blockers 1–2 sentences; the full audit record stays in the index
  file and git history, never in the delivered report (user rule 2026-09-24).

Base directory for this skill: /home/me/.agents/skills/verbatim-goal-anchoring
Relative paths in this skill (e.g., scripts/, references/) are relative to this base directory.

I'll start with the mandatory startup gate before anything else.

No active goal — putting the infinite static anti-stop goal now, per the startup gate.

Startup gate passed. Now the archive + project read.

No `docs/verbatim.md` here — and AGENTS.md says the operator's verbatim archive is deliberately **not published** in this repo. Probing for the private copy and the brain stack.

Found it — the archive lives in `.brain/`, not `docs/`. Reading it.

11MB archive, ~60 files. Getting the full index and the newest entries.

Goal 46.80 just closed. Reading the newest verbatim directives and project state.

Working tree has 62 uncommitted files (the L5 lanes 46.73–46.80). Now the extraction fan-out — round 1, launched in ONE step, in parallel.

4 lanes in flight. While they run, reading the newest operator words myself.

Archive's newest operator word is "conitnue". Collecting the extractors.

Extractor 2 landed a fully-evidenced goal. Collecting the rest.

All 4 lanes collected — **zero** returned "no other goal", so the archive is not exhausted. Four concrete candidates. Verifying the top-ranked one myself before writing it down.

Confirmed: **HEAD's config lacks the keys HEAD's registry asserts** (registry `ConfigKeyRegistry.php:145,153,154` vs config `teleframe.php:513`), while the working tree is green. HEAD is red; committed evidence claims green.

All verified. Writing goal **46.81** into the index.

Verified: AGENTS.md's claim that the regen gate "is not currently invoked by any workflow" is **false** — `.github/workflows/regen-gates.yml:148` declares it. Writing goal 46.81.

Goal 46.81 written. Executing — the commit series is serial by nature, so I run the gates myself and fan out independent verify lanes after.

Both gates green. Now phpstan on the changed packages.

All three gates green. Now excluding generated artifacts.

Now building the ordered commit series with explicit paths.

Tree clean — `COUNT=0`. Now the plan's step 3: **a gate never observed failing is not a gate.** Re-breaking each defect to prove it fires.

⛔ **The re-break stayed green.** That's a real finding — let me diagnose rather than move on.

⛔ My re-break was wrong, not the gate: `HEAD~10` **is** `aa8acdc8`, which already contains the fix. Redoing against the true pre-fix commit.

⛔→✓ **Gate proven load-bearing**: 2 failures / exit 1 on the revert, OK (76) / exit 0 restored, tree clean. Now the EntityParser group.

⛔→✓ **36 failures** on revert, OK (671/8954) restored, tree clean. Both gates proven load-bearing. Now the AGENTS.md corrections.

Six commands were missing from the contract. Correcting it.

Now the rule whose absence let eight goals check off with zero commits.

Now step 5. The full re-measure is CI's job per AGENTS.md, so I re-measure the one row the sweep flagged and record the rest honestly.

⛔ **The falsehood is worse than the sweep found.** 9 areas are marked `"kind": "measured"` while their own `source` says `[exit 1/2: another lane owned that run; seconds are a floor]`. A number from a corrupted run is not a measurement. Fixing the file.

Committed and clean. Now the judge-never-the-executor rule — fanning out independent verify lanes.
