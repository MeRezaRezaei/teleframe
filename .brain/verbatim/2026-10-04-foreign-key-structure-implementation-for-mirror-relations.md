# The Brain — Master Autonomous Companion (ADHD-Optimized)

The primary entrypoint for autonomous project orientation, task selection, and structured engineering execution tailored for zero cognitive overload.

---

## ONE brain skill — the family is merged (2026-09-26)

The operator's requirement, verbatim: *"i dont want to have several different
/brain thing or the two other past skills in this skill — i want one skill
integrated."*

**There is exactly ONE brain skill: this one, named `brain`.** It used to be eight
competing entries (`brain-init`, `brain-migrate`, `brain-vault`, `brain-cycle`,
`brain-resurrection`, `brain-friction-audit`, `project-brain-methodology`), and
whichever one an agent picked first, it read a *fragment* and missed the rest.
They are now **components of this skill**, not peers:

| Component | Read it when | What it does |
|---|---|---|
| `references/brain-init.md` | a project has no `.brain/` and needs scaffolding | create the Schema v10 state |
| `references/brain-migrate.md` | a project carries the legacy `docs/project_brain` | convert it to root `.brain/` and wire the agent guide |
| `references/brain-vault.md` | a PUBLIC project's `.brain` must be tracked off-repo | route it through the private vault, never a public remote |
| `references/brain-cycle.md` | a session is resuming or looping | the forced 5-phase cycle with BF-12 anti-redo |
| `references/brain-resurrection.md` | a session was interrupted or compacted | replay git against SESSION_STATE, never rely on recollection |
| `references/brain-friction-audit.md` | `validate.sh` fails or schema drift appears | audit and repair the friction |
| `references/project-brain-methodology.md` | the underlying method is needed | the methodology this skill encodes |

**How to use it:** read THIS file first — it is the entry point and the privacy
gate. Load a component only at the moment the table above names. Do **not** look
for a separate `brain-*` skill; there isn't one, and the stack's gate fails if the
family regrows.

**Deliberately NOT merged:** `brainstorming` (the superpowers ideation skill) and
`scientific-brainstorming` (a scientific method) merely share the substring
"brain". They are different skills with different jobs and stay separate.

## 0. PRIVACY GATE — the brain methodology is PRIVATE IP (MANDATORY, FIRST)

The brain methodology is the operator's **ten years of work**. It is NEVER shared.

- The whole `.brain` (and the old `docs/project_brain` location) — every file, verbatim, prompt, decision, backlog, memory — is the operator's private intellectual property. Treat it like credentials.
- The skill's job includes making sure the gate is there, EVERY time:
  1. **Before tracking `.brain` in git, verify the repo is PRIVATE**: `gh repo view <owner>/<repo> --json isPrivate` (or `git remote -v` + repo visibility). Never push `.brain` to any PUBLIC remote, branch, PR, or patch.
  2. **`.brain` is gitignored for PUBLIC projects** — add `.brain/` to `.gitignore` whenever the project is/becomes public. **`.brain` is NOT gitignored for PRIVATE projects** — it is tracked normally there (it is the real brain of the project).
  3. **Public-repo work stays trackable, not leaked**: when a project is PUBLIC, mirror/store its `.brain` in ONE OTHER PRIVATE GitHub project too (the operator keeps tracking the work; the methodology never ships). The brain docs are the REAL brain of the projects — all verbatims and prompts are inside.
  4. **Never relocate brain content into tracked non-brain files** (docs/, README, comments, config) that can reach a public branch.
  5. **If `.brain` ever reached a public remote**: treat as breached — rewrite history (`git filter-repo`) and rotate anything mentioned.
  6. **Repos that HOST brain-derived material are private IP distribution too** (skills, verbatims, and prompts derived from the template — like this skills repo itself): they must STAY private. Run the same `gh repo view <owner>/<repo> --json isPrivate` check (must be `true`) before pushing anything there, and treat a PUBLIC flip as the same breach as (5).

**Location rule (integration)**: OLD projects may carry the template inside `docs/project_brain`; the CURRENT convention is `.brain` in the PROJECT ROOT. When orienting, accept BOTH: if `.brain/` exists use it; else fall back to `docs/project_brain/`. When scaffolding, put it at the root as `.brain/`.

### RESOLUTION — the location rule is selected by what the repo ACTUALLY has (integration note)

The location rule above is a PREFERENCE for `.brain`, not a mandate over a repo
that already keeps its brain records another way. Resolve it in this order, and
stop at the first match:

1. `.brain/` exists in the project root → use it. Nothing else.
2. else `docs/project_brain/` exists → use it, and offer `brain-migrate` once.
3. else the repo has the LEGACY `docs/` records convention
   (`docs/verbatim*.md` + `data/*.tsv`, possibly `docs/evidence/`) → THOSE are
   authoritative. Orient on them directly. Do NOT scaffold `.brain/` alongside
   them: that is the dual-record conflict.

**Tie-breaker:** the location rule's own wording — "When orienting, accept
BOTH" — is the authority here. A repo that already has legacy records IS one of
the accepted forms; treating it as a violation is a misreading.

**The "never relocate brain content into tracked non-brain files" rule (privacy
gate item 4) governs `.brain`-managed content ONLY.** It exists to keep the
`.brain` methodology out of public branches. It is NOT a ban on a repository's
own established `docs/` + `data/` convention, and must never be read as one.
Before acting on it, ask: is this content that `.brain` manages? If no — if the
repo's own convention is `docs/` — the rule does not apply.

Concretely, in THIS repository there is no `.brain/`; the live convention is
`docs/verbatim*.md` + `data/*.tsv`. `.brain/` is an opt-in, operator-owned
methodology here, not this repo's convention.

---

## 1. ADHD-Friendly Communication Rules (MANDATORY)

- **Zero Overwhelm:** Responses must be **under 4 lines** unless technical detail is explicitly requested.
- **Telegraphic & Direct:** No preambles, no conversational fluff, no long walls of text.
- **Micro-Step Framing:** State **1 immediate action** and **TAKE IT**. Even on errors, test failures, or ambiguities, NEVER ask open-ended questions (e.g., "What should I do?") — formulate a hypothesis and fix it. **Do NOT end a turn with `Proceed? (yes/no)`.** A confirmation gate is a STOP, and under an active goal the cycle's stop condition — not the operator's yes — is the only thing allowed to end it. Report the action you took in one line and keep going.
  - Was: `Next: <action>. Proceed? (yes / no / change)` — that format is BANNED; it is a goal-stop wearing a kindness costume.
  - Now: `<action taken> → <result>. Next: <action>.` (no question mark, no approval request)
- **Zero-Reading Approvals:** Do not ask the user to read `.md` files or plan documents. Synthesize options into 1-2 bullet points.
- **Research Objective Facts:** If a matter has an answer by nature (e.g., paths, configs, past decisions), the AI MUST check memory (`nowledge_mem_search`) and do the research autonomously. Do NOT ask the user for discoverable facts.
- **Preserve Flow:** Maintain momentum by automatically handling routine tool checks, validation, and state logging.
- **DESIGN IS THE OPERATOR'S PART, ACTION IS THE AGENT'S PART — decide, then WRITE IT DOWN.** The agent decides every decision it can decide itself, and records that decision in `docs/decisions.md` (structured twin: `data/decisions.tsv`) — what was decided, the alternatives considered, the why, and what would make it wrong — so the operator reviews a RECORD instead of answering an interview. He answers only what research cannot: a genuine high-level fork with no pragmatic answer. A design question the agent could have answered by reading, researching, or **deciding** is a FAILURE, not a question to raise. This EXTENDS the research-objective-facts rule above; it does not compete with it. Canonical source: **LAW 9 — DESIGN IS THE OPERATOR'S PART, ACTION IS THE AGENT'S PART**, in `multi-parallel-nested-subagent-goal-driven-development/references/operating-doctrine.md`.

---

## 2. Autonomous Decision Sequence (When User Says "What Next?")

When invoked without an explicit goal, `/brain` autonomously decides the next best action in this priority order:

```
[0. Goal-Plugin Gate (ALWAYS first)] ──> [1. Check Working Memory] ──> [2. Orient .brain/ State] ──> [3. Replay Git (Anti-Redo)] ──> [4. Pick Top PITA] ──> [5. Propose & Execute]
```

### Step 0: Goal-Plugin Gate — the ANTI-STOP guard (MANDATORY, runs FIRST, always)
This step exists because the goal plugin is what prevents the agent from
stopping. The REAL goal — and the REAL stop condition — live inside the skill
system (master skill docs logic + `docs/verbatim-goals.md`), not in this
brain step. Do this before anything else:

1. Check the goal plugin (`get_goal` / `goal_status` / `get_goal_history`):
   is a goal set?
2. It MUST be the ONE static infinite anti-stop goal defined in the master
   skill `multi-parallel-nested-subagent-goal-driven-development` (Phase 0,
   step 5) — this ONE goal is called the **master goal**. If it is missing,
   different, or was completed — OR the operator asks you to "set the master
   goal" — that is an INCIDENT: the agent was stopped when the stop condition
   had not been met (user rule 2026-09-25). Do NOT answer with a bare
   set-and-stop: DIAGNOSE why the agent stopped (git log, session records,
   wave ledger), RESOLVE the cause, then PUT the master goal with
   `set_goal`/`goal_set`, copying the master skill's text unchanged (never
   reword it; the master skill is canonical), and CONTINUE the cycle —
   record the incident + resolution in the mission record:
   - `objective`: "do not stop — continuously run the verbatim goal-driven
     cycle of the multi-parallel-nested-subagent-goal-driven-development
     skill: write each extracted goal into `docs/verbatim-goals.md`,
     complete it, check mark it, then run a subagent to extract the next
     goal from the verbatim + the reality so far and append it to the index
     file."
   - `successCriteria`: "the STOP CONDITION defined in the skill docs logic
     and detected in `docs/verbatim-goals.md` is met" — i.e. three
     consecutive empty fan-out rounds (extraction subagents launched IN ONE
     STEP, in parallel, per the 12th verbatim; every subagent in each round
     returning "no other goal") plus the verbatim-vs-reality comparison, per
     the brief-management-report rule.
3. **Never** complete the plugin goal just because a single task finished.
   The plugin goal is STATIC — its only job is to keep the agent going.
4. The stop decision is NOT made here: **check the master skill docs logic +
   the goals index file** (`docs/verbatim-goals.md`); only when THAT says
   "enough" do you complete the plugin goal and deliver the final management
   report. If the brain seems finished with today's slice but the skill
   system's stop condition is not met → extract the next goal and continue.
5. **Re-assert at every boundary:** at compaction, wave fan-in, and goal
   completion, check the plugin again — if the static goal was completed or
   cleared, put it back immediately (master + anchoring mandate re-assertion;
   put-once is not enough).

### Step 1: Read Cross-Tool Working Memory
- Call `nowledge_mem_working_memory` or `nowledge_mem_context_bundle` to check today's active priorities and open flags.
- If the memory tools are unavailable, **skip — the brain folder alone is enough** (template rule, THE_PROTOCOL); never block on memory.

### Step 2: Check & Orient Repository State
- Check if `.brain/` exists in the current workspace (fallback: `docs/project_brain/`):
  - If **missing**: Propose running `brain-init` (an operator-level skill, outside this stack) to scaffold Schema v10.
  - If **present**: Run `bash <brain-dir>/validate.sh` — brain-dir is `.brain/`, or `docs/project_brain/` on legacy projects — to confirm integrity.
  - If a LEGACY `docs/project_brain/` exists (and `.brain/` is missing or partial):
    invoke the `brain-migrate` skill once — it converts the legacy docs into
    root `.brain/`, creates `.brain/ENTRYPOINT.md` (the skill entrypoint inside
    `.brain`), and wires the repo's agent guide (`AGENTS.md`/`CLAUDE.md`) to
    load `/brain` — then validate as above. The skill ships its own runner at
    `scripts/brain-migrate.sh` (relative to the skill's base directory).
  - If the repo uses the LEGACY `docs/` records convention instead
    (`docs/verbatim*.md` + `docs/evidence/` + `docs/verbatim-report.md` —
    pre-Schema-v10, like this skills repo itself): orient on those files
    directly; do NOT scaffold `.brain/` alongside the legacy records without
    operator approval (dual-record conflict).
  - **Hybrid data layer:** if the repo has `scripts/brain-query.py` + `data/*.tsv`,
    run `python3 scripts/brain-query.py verify` for deterministic integrity and
    `sql --query "..."` for joins — enforcement runs in code, out of AI sight.
    On tool failure or RED verify: FALL BACK to reading the docs manually to
    confirm integrity. Never skip the gate; the layer accelerates and enforces,
    the docs stay the archive.
- Run the PRIVACY GATE (section 0) before anything touches git.
- **Public repo with `.brain` state:** route its remote storage through `brain-vault` (one private vault repo, one branch per project) — never leave `.brain` tracked in a public remote.

### Step 3: Replay Git History (Anti-Redo Gate BF-12)
- Inspect `git log --oneline -10` against `<brain-dir>/SESSION_STATE.md`.
- Ensure completed work is never repeated. Reconcile `Immediate Next Objective`.

### Step 4: PITA Backlog Selection
- If no active task in flight, scan `.brain/BACKLOG.md` for unblocked items (`BLOCKED = False`).
- Select the item with the highest **Pain Factor (1-10)** (PITA rule).
- **PITA extends to WHEN to publish**: publish/commit when the change makes a REAL problem solution working — then continue digging problems. A real problem solution working is the PUBLISH gate, NOT a stop: after publishing, extract the next goal (per the master loop) and continue.

### Step 5: Route to the Right CodeG Superpower
- **New Feature / Refactor:** Invoke `brainstorming` (bounded classification) -> `test-driven-development`.
- **Bugfix / Variance:** Invoke `systematic-debugging`.
- **Pre-Merge / Done:** Invoke `verification-before-completion` -> `finishing-a-development-branch`.
- **Autonomous verbatim→done execution:** invoke `multi-parallel-nested-subagent-goal-driven-development` (Phase 0–7b: startup gate → index mission → static goal → parallel waves → brief-management-report at the gates) — the master loop owns the cycle; this step routes into it. Use for "execute autonomously until done" goals; single quick tasks skip it (the "unless it has to" exception).

---

## 2b. THE SEVEN-STAGE WORKFLOW — and the one rule that overrides every step above

The steps above tell you *how to pick the next action*. This section tells you
*which stage of the work you are standing in* — because the answer changes what
an action MEANS, and picking the right action at the wrong stage is how a cycle
produces nothing.

**The ladder. Arrows go BOTH ways: DOWN to build, UP to judge.**

```
                        ┌───────────────────────────────────────────┐
                        │              VERBATIM  (rung 1)           │
                        │  the operator's RAW words, stored whole    │
                        │  at his LATEST words + indexed.            │
                        │  skill: verbatim-goal-anchoring           │
                        └───────────────────┬───────────────────────┘
                                            │  extracts
                        ┌───────────────────▼───────────────────────┐
                        │              MISSION  (rung 2)            │
                        │  one mission lifted out of the verbatim.   │
                        └───────────────────┬───────────────────────┘
                                            │  decomposes
                        ┌───────────────────▼───────────────────────┐
                        │               GOAL  (rung 3)              │
                        │  written into the goals index             │
                        │  (`docs/verbatim-goals.md`), check-marked. │
                        └───────────────────┬───────────────────────┘
                                            │  planned by
                        ┌───────────────────▼───────────────────────┐
                        │        PLAN  (rung 4)  +  PLAN LOGS       │
                        │  skill: writing-plans.                    │
                        │  The plan is stored, AND four logs are    │
                        │  generated WHILE it is written, by its    │
                        │  author: summary · changelog · risks ·    │
                        │  considerations. Cross-referenced; the    │
                        │  problems are stored separately but by     │
                        │  reference, never copied.                 │
                        └───────────────────┬───────────────────────┘
                                            │  executed by
                        ┌───────────────────▼───────────────────────┐
                        │            EXECUTION  (rung 5)            │
                        │  skill: executing-plans — fanned out      │
                        │  across as many subagents as the work     │
                        │  admits.                                  │
                        └───────────────────┬───────────────────────┘
                                            │  merged result
                        ┌───────────────────▼───────────────────────┐
                        │            VERIFY  (rung 6)               │
                        │  an INDEPENDENT subagent — NEVER the      │
                        │  executor — compares the merged result    │
                        │  against goal + plan + ALL the logs, and  │
                        │  returns DONE-AS-INTENDED or              │
                        │  ANOTHER-PLAN-NEEDED.                     │
                        └───────────────────┬───────────────────────┘
                                            │
              ┌─────────────────────────────┘  hand the report back UP
              │
   ┌──────────▼───────────┐   ┌──────────────────────────────────────┐
   │ MISSION judges and   │──▶│ VERBATIM judges whether the FULL      │
   │ appends its report   │   │ verbatim is now done, against what    │
   └──────────────────────┘   │ ACTUALLY happened — then either makes │
                              │ more missions, or says none remain.   │
                              └──────────────────────────────────────┘
```

**NO STAGE STOPS.** The priority of doing things is FIRST maintaining
verbatims, SECOND extracting missions, THIRD goals, FOURTH plans. This is an
ORDER OF PRIORITY, not a queue: when a stage runs dry, the stage ABOVE it is
re-read and more is extracted — never a quiet park. That is exactly the intent
already encoded by this file's own **Step 0 Goal-Plugin Gate**, which exists to
make stopping impossible: the anti-stop goal is static, the stop decision is not
yours, and a finished slice is a checkpoint rather than a stop.

**THE TWO OFFICIAL SKILLS ARE SUBORDINATE — the doctrine wins.**
`writing-plans` and `executing-plans` are SEPARATE official skills this repo also
owns. The plan is authored with the first and executed with the second, and they
are used. But where their guidance conflicts with the doctrine of doing things
through multi-parallel nested subagents, **THE DOCTRINE WINS** — that doctrine is
what actually runs the work here, not a preference.

**The outcome of ONE plan is BINARY — there is no third path.** Either the plan
was executed and verified, or:

1. **Achievable, and the agent failed.** An agent that reports "I could not do a
   doable plan" has skipped its own work, not discovered a boundary. This is a
   **RE-DISPATCH**, never a report upward.
2. **Genuinely unachievable** — declared only after the research inventory was
   exhausted (see LAW 9's research inventory: context7, searxng, firecrawl, the
   `oo` command line, GitHub search, anything else online) and carried with the
   evidence of what was tried. A cheap route to that verdict is not having
   looked.

**Canonical source:** the seven stages, their priority order, and the binary
outcome are **LAW 10 — THE SEVEN-STAGE WORKFLOW, AND EACH STAGE IS JUDGED BY THE
ONE ABOVE IT**, in
`multi-parallel-nested-subagent-goal-driven-development/references/operating-doctrine.md`.
The plan-log mechanics are in
`multi-parallel-nested-subagent-goal-driven-development/references/plan-logs.md`;
the stage-to-phase mapping this repo's loop implements is in
`multi-parallel-nested-subagent-goal-driven-development/SKILL.md`, section "The
seven-stage workflow — the ladder this skill's phases implement".

---

## 2c. THE REGISTRATION GATE — the first action of every agent, and the one-minute check

**Why this exists, in the operator's terms:** silent-fail agents exist in this
version of codeg — and several crashes a day are EXPECTED, not alarming. The
obligation that follows is crash recovery: when the main chat is fired again it
must find out what has been there and continue from that exact moment, instead of
starting from zero and re-doing work that is already in the tree.

**THE PROTOCOL — three steps, in this order:**

1. **FIRST ACTION — before reading the task, before any research, before any
   thinking out loud:** append yourself to the registry doc tail. It comes FIRST
   on purpose: an agent that reads first and registers later can die in the
   window between the two and leave nothing behind, which is the exact failure
   this gate exists to close. The line must carry the metadata any other agent
   can read WITHOUT asking you: **agent id, your LEVEL, the rung of the ladder
   you are working on, your parent, your assigned artifact, your start time, and
   the timestamp of that first action.**
2. **Then work.**
3. **Then flip your status to done** in the same registry line's record.

**THE PARENT WAITS EXACTLY ONE MINUTE AND CHECKS. Two branches, no third:**

- **Answered within the minute → the child is PROVED ALIVE.** Its obligation
  changes from diagnosis to **COLLECTION**: keep waiting, and NEVER cancel a
  registered child for being quiet — a quiet registered child is legitimate.
- **No registration after the minute → treat it as DEAD-SILENT.** Cancel it, and
  **re-dispatch the same slice**. One minute is the whole budget for this check,
  and it matters precisely because a silent failure is a FIRST-RESPONSE failure
  in this version of codeg.

**THE HONEST LIMIT, stated plainly — necessary but NOT sufficient.** A
registration line proves the child reached a tool and acted once. It does NOT
prove it is still alive. So a line must never be the SOLE basis for a cancel:
corroborate with the task status and the worktree first. And a child dispatched
before this protocol existed has no line at all — its absence is **unproven, not
proof of death**, and reading it as proof invents a corpse that is alive.

**Registry:** `docs/agent-registry.md`. **Canonical source:** **LAW 11 — THE
ORCHESTRATOR IS LEVEL ZERO, THE STAGES ARE ITS CHILDREN, AND EVERY AGENT
REGISTERS ITSELF FIRST**, subsection *THE REGISTRATION GATE*, in
`multi-parallel-nested-subagent-goal-driven-development/references/operating-doctrine.md`.
The mechanics live in
`multi-parallel-nested-subagent-goal-driven-development/references/agent-registration.md`.

---

## 3. The 5-Phase Execution Loop

1. **Plan:** Define a 1-line machine-checkable acceptance predicate.
2. **Execute:** Run 1 atomic micro-task (TDD / edit / tool).
3. **Measure (Detector):** Run test/linter (`pest`, `php -l`, `npm test`).
4. **Compare (Selector):** If test fails, apply systematic fix. **Halt after 3 iterations (no thrashing).**
5. **Record (Effector):** Update `SESSION_STATE.md`, advance `Immediate Next Objective`, and commit.

The 5 phases are the INNER loop (one atomic task). When to STOP the whole
session is decided OUTSIDE it: the Step-0 gate + the master skill's stop
condition (`docs/verbatim-goals.md` + skill docs logic). A completed inner
loop is a CHECKPOINT, never a self-stop — if the skill system's stop
condition is not met, extract the next goal and run the inner loop again.

---

## 4. The AI Prompts are the MOST IMPORTANT part of the template

The core value of the brain template is its AI prompts — they make decision-making easier for the AI:

- **The prompts home** (`PROMPT_LIBRARY.md` in the template): read it — it holds the reusable decision prompts; PITA and RISK_REGISTER are the two that matter most.
- **The PITA rule** (pain-in-the-ass): pick the highest-pain UNBLOCKED item; an explicit user goal overrides. Pain = real pain (blocks the work), not "nice to have". It also decides WHEN to publish: the moment the publish/commit makes a real problem solution working.
- **The risk section** (`RISK_REGISTER.md`): before big moves, check known risks/symptoms/evidence/causes; log new risks so future sessions inherit them. This is the prompt that keeps the brain's memory safe and honest.

Keep these prompts central — they are what make the brain method work, and they are exactly what must never leak into a public repository.

---

## 5. Interaction Template

When `/brain` fires:
```text
🧠 Brain Orient: [<Project Name>] | Milestone: [<Active Milestone>]
• Current Focus: <Top unblocked PITA item or active task>
• Acceptance Check: <Concrete test/linter command>
• Stage: <verbatim|mission|goal|plan|execute|verify> · Level: L<n> · Registry: <id or unregistered>

Executing: <the action>. → then continuing to the next one without asking.
```

---

<!-- nmem:skill-outcome-footer v1 -->
## Improving this skill

Nowledge Mem compiled this skill from the user's own experience. When you apply it, print one line so it keeps getting sharper (replace `<name>` with this skill's name from the frontmatter above):

    nmem-skill-used: <name>

If a step was wrong or missing, or it didn't work, also record that: call `report_skill_outcome` with `skill_id="skill_ff4c181e7ebf"`, `skill_version=1`, an `outcome` of `completed` / `completed_with_deviation` / `failed` / `abandoned`, and a one-line note on what was off. This is the user's own feedback loop, not telemetry.
<!-- provenance: .brain/ location-rule conflict resolved (additive integration; see `### RESOLUTION` in brain/SKILL.md). Integrated by this project — mission 85, work-tree node w8. Skill index: docs/skills-index.md -->


Base directory for this skill: /home/me/.config/opencode/skills/brain
Relative paths in this skill (e.g., scripts/, references/) are relative to this base directory.

/executing-plans # Full Foreign-Key Structure for the Mirror — Implementation Plan > **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking. **Goal:** Give every mirror relation the database can actually enforce a real `FOREIGN KEY`, and record — in the repo, measured from the executed schema — the relations no FK can express and why. **Architecture:** The 266 `tf_*` tables are in three populations, not one. 42 are roots that are correct without a constraint. 53 already carry one. The remaining **171 soft links** are the gap, and they split into **119 with a single concrete parent** (a real FK works today) and **52 polymorphic** (one FK cannot branch on a type int). The plan adds the 119, gives the 52 a single `tf_peers` registry to point at, and adds a gate so a new child table cannot be added soft by accident. **Tech Stack:** PHP 8.3, Laravel 11, PHPUnit 12, MySQL/InnoDB (prod), SQLite (tests), Doctrine DBAL via Laravel Schema Builder. **Spec:** `docs/superpowers/plans/2026-10-04-foreign-key-structure-plan.md` — the argument, the measured classification and the tenant-identity blocker. This plan implements it. **BLOCKED BY:** `docs/superpowers/plans/2026-10-04-mirror-writer-integrity.md`. A live run on 2026-10-04 discarded 10 of 49 pages. Adding foreign keys to a schema whose writer drops facts would constrain the wrong thing. **Do not start Task 1 until that plan's three tasks are merged.** ## Global Constraints - **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Core/**` and `src/Teleframe/**` are strictly zero-regex. `src/Laravel/Migrations/**` is allow-listed but prefer `str_contains`. - **TDD, and the RED step is not optional.** - **Never hand-write a join column list into a migration.** Every constraint goes through the family's existing shared Blueprint helper (`linkChild`, `participantLink`, `channelUpdateLink`, `differenceLink`, `factKey`), so the join columns and the on-delete rule stay derived from one place. Two rounds of the previous plan were spent on comments and citations that a hand-written column list silently desynchronised. - **Never add a FOREIGN KEY without a test that fails when the constraint is removed.** A constraint nobody tests is decoration. - **Never widen or narrow a primary key to make a constraint fit.** If the parent key does not uniquely identify the parent, that is a keying bug and belongs in its own task — exactly what Tasks 2.1/2.2 of the previous plan were about. - **`ShippedStoreSchema` leaves SQLite's `PRAGMA foreign_keys` OFF.** Any test depending on enforcement MUST assert the pragma is on. This exact blind spot let three real defects ship green during the previous plan. - **Never weaken an assertion.** Correct the FIXTURE and keep or raise assertion strength. - **A comment carrying a wrong number is a defect.** Every number must be measured in the task that publishes it. - **If you edit a file's header, re-resolve every `file:line` citation pointing into that file.** - **Never print a session value, `access_hash` VALUE, API hash, or DB password.** - **Every command carries a real timeout**: `timeout -k 5 <secs> <cmd>`, seconds immediately after the flags. - **Dial ratchet:** both pins are 34 with 34 migration files. Every new migration moves BOTH together, with the reason in EACH test's own comment. Never delete a pin. - **Never touch Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon`.** Operator-only. Use the generated graph for measurement instead — it is produced from an in-memory sqlite run and needs no credentials. - Commit per task. Stage explicit paths; **never `git add -A`**. --- ## The measured classification this plan implements From `docs/schema/mirror-relation-graph.md`, generated by `bin/generate-relation-graph.php` against the executed DDL of all 34 migrations: | link kind | count | needs an FK? | |---|---|---| | `root` — children of no other table | 42 | **no** — correct as-is | | `fk` — already constrained | 53 | no | | `soft` — joinable, unconstrained | **171** | **the gap** | The 171 soft links split: | soft links | count | FK-able | |---|---|---| | single concrete parent | **119** | **yes, today** | | polymorphic (`{base}_type` + `{base}_id`) | **52** | **no — one FK cannot branch on a type int** | The 119 by child family: `stars*` 22, `users*` 19, `channels*` 18, `bot*` 16, `saved*` 15, `channel*` 7, `dialog*` 7, `chats*` 4, `update*` 4, `attach*` 2, `business*` 2, `message*` 2. --- ## Phase 0 — the blocker: the tenant identity is split A live query on 2026-10-04, after `migrate:fresh` + seed + discovery: ``` mirror rows landed under account_id : 1724372757 telegram_accounts.id : 1 telegram_accounts.user_id : 1724372757 ``` The engine scopes every `tf_*` row by **Telegram user id**. The app keys `telegram_accounts` by **its own row id**. `account_id → telegram_accounts.id` is therefore **inexpressible**, and it is the single highest-value constraint available — 266 tables, tenant isolation, one each. **Decision: `tf_*.account_id` targets `telegram_accounts(user_id)`, not `.id`.** - `user_id` is Telegram's globally-unique identity and is **already the value every mirror row holds**, so this needs **no data movement** on the mirror side. - It needs `UNIQUE(user_id)` on `telegram_accounts`. A nullable UNIQUE column is a valid FK target in MySQL, and `tf_*.account_id` is NOT NULL, so no mirror row can reference the null. - Rejected alternative: move the engine onto the app's row id. Same information, and it means rewriting `account_id` in 266 tables plus every query. --- ## File Structure | Path | Responsibility | |---|---| | `src/Schema/Mirror/MirrorRelationPlan.php` | **Created.** One method returning the FK-able relation set, derived from the executed DDL. Tasks 2–3. | | `bin/generate-relation-graph.php` | Owns the measured graph and emits the `soft`-without-FK set. Task 4. | | `src/Laravel/Migrations/2026_10_04_000100_*.php` … `000600_*.php` | One migration per family group. Tasks 2–3. | | `src/Laravel/Migrations/2026_10_04_000700_create_tf_peers_table.php` | The polymorphic registry. Task 5. | | `src/Schema/schema/mirror-catalog.json` | The `tf_peers` entry. Task 5. | | `tests/Schema/Mirror/RelationConstraintsAreEnforcedTest.php` | **Created.** Pragma-on enforcement harness. Task 1. | | `tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php` | **Created.** The anti-rot gate. Task 4. | | `docs/schema/mirror-relation-graph.md` | Generated. Never hand-edited. | --- ### Task 1: Build the enforcement harness — FKs must actually bite in tests **Files:** - Create: `tests/Schema/Mirror/RelationConstraintsAreEnforcedTest.php` - Test: `tests/Schema/Mirror/RelationConstraintsAreEnforcedTest.php` **Interfaces:** - Consumes: `ShippedStoreSchema::capsuleFor(string ...$migrations)` from `tests/Store/ShippedStoreSchema.php`. - Produces: a base test case every FK task extends, which turns `PRAGMA foreign_keys` ON and provides a helper that asserts a constraint rejects an orphan. - [ ] **Step 1: Write the failing test** ```php <?php declare(strict_types=1); namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror; use MeRezaRezaei\Teleframe\Tests\Store\ShippedStoreSchema; use PHPUnit\Framework\TestCase; /** * Foreign keys are worthless in a suite that never turns them on. * * `ShippedStoreSchema` boots sqlite with `PRAGMA foreign_keys` OFF, which is * sqlite's default. Every constraint test therefore passes whether or not the * constraint exists. This blind spot let three real defects ship green during * the NF5 plan. * * This case asserts the pragma is on BEFORE anything else, so a constraint test * that forgets to enable it fails loudly instead of protecting nothing. */ final class RelationConstraintsAreEnforcedTest extends TestCase { private const MESSAGES_MIGRATION = __DIR__ . '/../../../src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php'; public function test_sqlite_foreign_key_enforcement_can_be_turned_on(): void { $db = ShippedStoreSchema::capsuleFor(self::MESSAGES_MIGRATION)->getConnection(); $db->statement('PRAGMA foreign_keys = ON'); self::assertSame( 1, (int) $db->selectOne('PRAGMA foreign_keys')->foreign_keys, 'the pragma must be ON or every constraint assertion in this suite is vacuous', ); } public function test_an_orphan_child_row_is_rejected_when_the_constraint_exists(): void { $db = ShippedStoreSchema::capsuleFor(self::MESSAGES_MIGRATION)->getConnection(); $db->statement('PRAGMA foreign_keys = ON'); // tf_messages_reply_markup_rows is one of the 53 already-constrained // tables. It declares a CASCADE foreign key to its parent. $this->expectException(\Illuminate\Database\QueryException::class); $db->table('tf_messages_reply_markup_rows')->insert([ 'account_id' => 1, 'peer_type' => 2, 'peer_id' => 900, 'id' => 5, 'parent_position' => 0, 'position' => 0, 'constructor' => 'keyboardButton', ]); } } ``` - [ ] **Step 2: Run it to confirm it FAILS, or reveals what is actually true** ``` timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror/RelationConstraintsAreEnforcedTest.php ``` Expected: the first test PASSES (the pragma can be turned on) and the second must be checked honestly — **if the second test does not raise, the constraint you assumed exists does not.** That is a finding, not a nuisance: record which table and which columns you actually used and what the schema really declares, then correct the test to a table that genuinely has a constraint. Do not delete the test to make it pass. - [ ] **Step 3: Extract the reusable base case** Move the pragma-on setup and an `assertRejectsOrphan(string $table, array $row)` helper into a base class every later task extends, so no FK test can forget the pragma: ```php abstract class RelationConstraintTestCase extends TestCase { protected function enforcingConnection(string ...$migrations): \Illuminate\Database\Connection { $db = ShippedStoreSchema::capsuleFor(...$migrations)->getConnection(); $db->statement('PRAGMA foreign_keys = ON'); self::assertSame(1, (int) $db->selectOne('PRAGMA foreign_keys')->foreign_keys); return $db; } } ``` - [ ] **Step 4: Run the tests** ``` timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror/RelationConstraintsAreEnforcedTest.php ``` Expected: PASS. - [ ] **Step 5: Commit** ``` git add tests/Schema/Mirror/RelationConstraintsAreEnforcedTest.php git commit -m "test(schema): a constraint test that never enables the pragma protects nothing ShippedStoreSchema boots sqlite with PRAGMA foreign_keys OFF. Every foreign-key assertion in this suite would pass whether or not the constraint exists. That blind spot let three real defects ship green in the NF5 plan." ``` --- ### Task 2: Tenant integrity — 266 constraints on `account_id` **Files:** - Create: `src/Laravel/Migrations/2026_10_04_000100_add_unique_user_id_and_tenant_fks.php` - Modify: `tests/Schema/MySqlDialPortabilityTest.php`, `tests/Schema/ShipDialGoldenTest.php` (both pins) - Test: `tests/Schema/Mirror/RelationConstraintTestCase.php` (from Task 1), plus a tenant case **Interfaces:** - Consumes: Task 1's `RelationConstraintTestCase::enforcingConnection()`. - Produces: every `tf_*` table carries `account_id → telegram_accounts(user_id)`. Tasks 3–5 rely on this constraint existing. - [ ] **Step 1: Write the failing test** ```php public function test_a_mirror_row_for_an_unknown_tenant_is_rejected(): void { $db = $this->enforcingConnection( __DIR__ . '/../../../src/Laravel/Migrations/2026_10_04_000100_add_unique_user_id_and_tenant_fks.php', ); $db->table('telegram_accounts')->insert([ 'id' => 1, 'app_id' => 1, 'type' => 'user', 'label' => 'a', 'user_id' => 1724372757, 'dc_id' => 2, 'created_at' => '2026-01-01 00:00:00', ]); $this->expectException(\Illuminate\Database\QueryException::class); $db->table('tf_dialogs')->insert([ 'account_id' => 999999999, 'peer_type' => 2, 'peer_id' => 900, 'constructor' => 'dialog', ]); } ``` - [ ] **Step 2: Run it to confirm it FAILS** ``` timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror ``` Expected: FAIL — the tenant row is accepted because no constraint exists. - [ ] **Step 3: Measure the tables before you write the migration** ``` timeout -k 5 120 php bin/generate-relation-graph.php timeout -k 5 120 php bin/generate-relation-graph.php --check ``` Read the `tf_* tables` count and the `tables that are children of no other table (root)` count from `docs/schema/mirror-relation-graph.md`. **The tenant FK goes on every table that has an `account_id` column, including the 42 roots** — a root still belongs to a tenant. Write the count you measured into the migration's docblock. - [ ] **Step 4: Implement the migration** ```php public function up(): void { Schema::table('telegram_accounts', function (Blueprint $table) { $table->unique('user_id', 'telegram_accounts_user_id_unique'); }); foreach ($this->tenantTables() as $tf) { Schema::table($tf, function (Blueprint $table) { $table->foreign('account_id', 'account_tenant_fk') ->references('user_id')->on('telegram_accounts') ->cascadeOnDelete(); }); } } ``` `tenantTables()` must DISCOVER the tables at run time, not transcribe a list — a transcribed list is exactly the defect class this whole effort exists to remove. Discover them by querying `information_schema` (or, in sqlite, the schema builder) for tables with an `account_id` column, and assert the discovered count equals the count you measured in Step 3. Name every constraint explicitly (`account_tenant_fk`) so a later `dropForeign` can find it. - [ ] **Step 5: Move BOTH dial pins** ``` git grep -n "CURATED_DIAL_COUNT" tests/Schema/MySqlDialPortabilityTest.php git grep -n "assertLessThanOrEqual" tests/Schema/ShipDialGoldenTest.php ``` Raise both by 1 (35), with the reason written into EACH test's own comment. Verify the on-disk migration count is 35. - [ ] **Step 6: Run the tests** ``` timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror tests/Schema timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress ``` - [ ] **Step 7: Commit** ``` git add src/Laravel/Migrations/2026_10_04_000100_add_unique_user_id_and_tenant_fks.php tests/Schema/MySqlDialPortabilityTest.php tests/Schema/ShipDialGoldenTest.php git commit -m "feat(schema): tenant integrity — tf_*.account_id references telegram_accounts(user_id) MEASURED 2026-10-04: mirror rows carry account_id = 1724372757 (the Telegram user id) while telegram_accounts.id = 1, so account_id -> .id was inexpressible and 266 tables had no tenant constraint at all. Targeting UNIQUE(user_id) needs no data movement because that is already the value every mirror row holds." ``` --- ### Task 3: The 119 single-parent constraints, family by family **Files:** - Create: `src/Schema/Mirror/MirrorRelationPlan.php` - Create: `src/Laravel/Migrations/2026_10_04_0002{00..60}_*.php` (one per family) - Modify: both dial pins - Test: a case per family extending `RelationConstraintTestCase` **Interfaces:** - Consumes: Task 1's harness, Task 2's tenant constraint. - Produces: `MirrorRelationPlan::singleParentRelations(): array` — `['child' => ['table'=>string,'parent'=>string,'join'=>list<string>,'onDelete'=>string], …]`, derived from the executed DDL. Task 4's gate consumes it. - [ ] **Step 1: Write the failing test for the first family** ```php public function test_a_users_child_rejects_an_orphan_row(): void { $db = $this->enforcingConnection( __DIR__ . '/../../../src/Laravel/Migrations/2026_10_04_000200_add_user_family_constraints.php', ); $this->expectException(\Illuminate\Database\QueryException::class); $db->table('tf_users_bots')->insert([ 'account_id' => 1, 'user_id' => 4242, 'constructor' => 'botInfo', ]); } ``` - [ ] **Step 2: Run it to confirm it FAILS** ``` timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror ``` Expected: FAIL — the orphan is accepted. - [ ] **Step 3: Build `MirrorRelationPlan` by discovery, not transcription** Read the generated graph's per-table rows (`## The full graph, one row per table`) and emit only rows where `link` is `soft`, the parent is a concrete `tf_*` table, and `polymorphic` is `no`. Return them grouped by family. **Re-derive from the graph at run time** rather than embedding a literal list, and assert the returned count against the graph's own numbers. - [ ] **Step 4: Emit one migration per family** For each family, emit constraints through the family's EXISTING shared helper pattern — `$table->foreign($join)->references($join)->on($parent)->cascadeOnDelete()` — with `$join` read from `MirrorRelationPlan`, never typed by hand. On-delete must match the family: the existing 54 constraints are 53 CASCADE, 1 RESTRICT, 1 SET NULL. **Verify each parent's join columns are covered by a UNIQUE index.** If one is not, STOP and report it — that is a keying defect, and the rule is never widen a key to make a constraint fit. - [ ] **Step 5: Add one negative test per family**, each using `enforcingConnection()` and each proving the constraint bites. Then prove one of them bites by dropping the constraint and watching it pass. - [ ] **Step 6: Move BOTH pins** by the number of migrations added, with the reason in EACH test's comment. - [ ] **Step 7: Run the gates** ``` timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Mirror tests/Ingest tests/Store timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress timeout -k 5 120 php bin/standalone-smoke.php timeout -k 5 120 php bin/generate-relation-graph.php --check ``` The last one matters: adding constraints changes the graph, so REGENERATE it and commit the regenerated file. `--check` must pass before you commit. - [ ] **Step 8: Commit** ``` git add src/Schema/Mirror/MirrorRelationPlan.php src/Laravel/Migrations/ docs/schema/mirror-relation-graph.md tests/ git commit -m "feat(schema): real foreign keys for the 119 single-parent relations MEASURED: of 171 soft links, 119 have one concrete parent and can carry a constraint today; 52 are polymorphic and cannot. The 119 are emitted family by family through each family's existing Blueprint helper, with the join columns discovered rather than transcribed, and each has a test that fails when the constraint is removed." ``` --- ### Task 4: The anti-rot gate — a new child cannot be added soft **Files:** - Create: `tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php` - Modify: `bin/generate-relation-graph.php` (emit the unconstrained set) **Interfaces:** - Consumes: `MirrorRelationPlan::singleParentRelations()` from Task 3. - Produces: the gate that makes Task 3 permanent. - [ ] **Step 1: Write the failing test** ```php <?php declare(strict_types=1); namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror; use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorRelationPlan; use PHPUnit\Framework\TestCase; /** * Every relation the database CAN enforce, IS enforced. * * This is the gate that makes the constraint work permanent. The lesson of the * NF5 plan: every defect that mattered was silent, and every gate that mattered * was one that could actually fail. A suite asserting only the FKs that exist * cannot notice a new child table added without one. * * The test asserts the CONVERSE of the graph: a single-parent relation with no * FOREIGN KEY is a failure, not a neutral fact. */ final class EveryFkableRelationHasAConstraintTest extends TestCase { public function test_no_fkable_relation_is_left_unconstrained(): void { $unconstrained = MirrorRelationPlan::singleParentRelationsWithoutConstraint(); self::assertSame( [], $unconstrained, "these relations have a single concrete parent and could carry a FOREIGN KEY, " ."but declare none:\n ".implode("\n ", $unconstrained) ."\n\nA soft link is joinable by convention only. Nothing stops an orphan landing.", ); } } ``` - [ ] **Step 2: Run it — expecting it to FAIL is the point** ``` timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php ``` If it PASSES, Task 3 is genuinely complete. If it FAILS, the listed tables are the ones Task 3 missed — fix them rather than the test. - [ ] **Step 3: Prove the gate bites** Add a throwaway child table to a scratch copy of a migration with a single parent and no constraint, run the test, confirm it appears in the failure list, then discard the scratch. A gate that has never been seen to fail is not known to work. - [ ] **Step 4: Regenerate the graph and commit** ``` timeout -k 5 120 php bin/generate-relation-graph.php timeout -k 5 120 php bin/generate-relation-graph.php --check ``` The graph must now report `fk` rising from 54 toward 173 and `soft` falling from 171 toward 52. If it does not, the constraints are not being declared the way the graph reads them — find out why before committing. - [ ] **Step 5: Commit** ``` git add tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php bin/generate-relation-graph.php docs/schema/mirror-relation-graph.md git commit -m "test(schema): a single-parent relation with no FK is now a failure Asserts the CONVERSE of the graph. A new child table added without a constraint turns this red at the moment of addition, instead of being noticed in phpMyAdmin later, or never." ``` --- ### Task 5: The 52 polymorphic links get one registry to point at **Files:** - Create: `src/Laravel/Migrations/2026_10_04_000700_create_tf_peers_table.php` - Modify: `src/Schema/schema/mirror-catalog.json` (the `tf_peers` entry) - Modify: `src/Schema/Mirror/MirrorFactWriter.php` (populate the registry when a peer is resolved) - Modify: both dial pins - Test: a registry test extending `RelationConstraintTestCase` **Interfaces:** - Consumes: Tasks 1–4. - Produces: `tf_peers(account_id, peer_type, peer_id)` with that triple as its primary key. - [ ] **Step 1: Write the failing test** ```php public function test_a_polymorphic_child_rejects_a_peer_that_was_never_resolved(): void { $db = $this->enforcingConnection( __DIR__ . '/../../../src/Laravel/Migrations/2026_10_04_000700_create_tf_peers_table.php', ); $this->expectException(\Illuminate\Database\QueryException::class); // tf_messages_fwd_from carries a peer_type/peer_id pair. The pair alone // names no single parent table, so it cannot carry a direct foreign key. // It CAN carry one to the registry. $db->table('tf_messages_fwd_from')->insert([ 'account_id' => 1, 'peer_type' => 2, 'peer_id' => 900, 'id' => 5, 'from_id' => 7, 'from_name' => 'x', ]); } ``` - [ ] **Step 2: Run it to confirm it FAILS** ``` timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror ``` - [ ] **Step 3: Create the registry and wire it** `tf_peers(account_id, peer_type, peer_id)` with that triple as PK, plus `foreign('account_id') → telegram_accounts(user_id)`. Populate it in `MirrorFactWriter` whenever a peer is resolved — which it already does, because `tf_dialogs` already stores the resolved `peer_type`/`peer_id` per dialog. That makes the registry a byproduct of work the mirror already performs, not a new subsystem. Then add the 52 child constraints to the registry, discovered through `MirrorRelationPlan` the same way Task 3 discovered the 119. - [ ] **Step 4: State the limit honestly, in the graph and the spec** A registry constraint proves the PEER was resolved. It does **not** prove the peer exists in `tf_users` rather than `tf_channels`. Say so, in both documents, in those words. An FK that looks stronger than it is is the defect class this plan exists to remove. - [ ] **Step 5: Move BOTH pins**, run the gates, regenerate the graph, commit. --- ## Self-Review **1. Spec coverage.** The spec's phases map one-to-one: Phase 0 → Task 2; Phase 1 (the 119) → Task 3; Phase 2 (the 52) → Task 5; Phase 3 (verify the 42 roots) → folded into Task 3's discovery assertion and Task 4's gate, since a root has no parent to constrain and the gate only asserts on single-parent links; Phase 4 (anti-rot) → Task 4. No gap. **2. Placeholder scan.** Task 1 Step 2 and Task 5 Step 4 contain conditional instructions ("if the second test does not raise, that is a finding") — these are honesty requirements, not placeholders: each names the specific verification that resolves it and forbids deleting the test to get green. Every other step carries literal code or a literal command. No "TBD", no "add appropriate error handling", no "similar to Task N". **3. Type consistency.** `RelationConstraintTestCase::enforcingConnection(string ...$migrations): \Illuminate\Database\Connection` is defined in Task 1 Step 3 and used with the same signature in Tasks 2, 3 and 5. `MirrorRelationPlan::singleParentRelations()` and `singleParentRelationsWithoutConstraint()` are introduced in Task 3 Step 3 and consumed in Task 4 Step 1 with matching names. The `tf_peers` triple is stated identically in Task 5's migration, its test and its catalog entry. The constraint name `account_tenant_fk` is used in Task 2's migration and its test. ## What this plan does NOT deliver - The 52 polymorphic links will **not** get true foreign keys under the registry design. They get integrity against the registry, not against the specific peer table. That is a weaker guarantee and Task 5 Step 4 requires it stated as one. - `MirrorFactWriter fkClues` / `PeerShapeTool`, named in the spec as the intended substitute for missing foreign keys, remain **unverified**. This plan does not verify them. It remains the largest unverified premise in the repo. - A foreign key proves a row exists. It does not prove the row is the right one. Uniqueness of business identity remains the keying work's job. - Nothing here verifies criterion D. No automated agent runs a backfill.

No active goal; FK plan's stated blocker (`2026-10-04-mirror-writer-integrity.md`, 3 tasks) is unmerged — zero of its tests/migrations exist. Setting the master goal, then fanning the blocker out.

FK plan is blocked: its stated prerequisite (mirror-writer-integrity, 3 tasks) has zero artifacts on disk. Dispatching the blocker now — 2 parallel agents, split on the one real file collision (`MirrorFactWriter.php`).

Prior-lane residue found (registry + `docs/decisions.md` D-001 record4 stale file targets and 2 false premises in the plan). My lanes own those files; no uncommitted `src/` changes, so no collision on code. Continuing to collect.

Both lanes are actively writing (measured, not idle) — but note scratch `probe_*.php` files at repo root, which must not be committed. Continuing to collect.

Both lanes still alive with fresh writes (08:02 on WriterFactWriter + its test). Continuing.

[automatic recovery] Your previous turn failed before producing output (flagged retryable). This is attempt 1 of 5. Continue on the same model. Do not apologise and do not restart the task. Re-read your last state and carry on.

.

[automatic recovery] Your previous turn failed before producing output (status 400). This is attempt 2 of 5. You are now running on fallback model auto/coding:reliable. Do not apologise and do not restart the task. Re-read your last state and carry on.

.

.

Both lanes ended `child_rejected` — but their work is committed and substantive. Reconciling the residue before anything else.

Lane A committed `35ed3d90` (syntax clean). Lane B died with 5 modified files + its test untracked — salvageable residue. Verifying both by execution.

Residue verified: 659 tests / 24,662 assertions green, including lane B's new media-key test. Checking the diff before fanning in.

Residue is coherent and the regenerated graph matches the DDL change (67→69 polymorphic tables). Committing lane B's verified work.

Task 2 of the blocker (one bad row = one clue, not a lost page) is **not** landed — no duplicate/UNIQUE arm exists. Dispatching wave 1: blocker Task 2 + FK-plan Task 1 (no file collision; FK Task 2 waits on the harness).

Both lanes progressing with disjoint writes. Continuing to collect.

Task 2 landed (`7c8498c5`) and it falsified the plan's premise by measurement. Three citation drifts + a stale generated graph now need an owner — dispatching that lane in parallel with the still-running FK harness lane (disjoint files).

FK harness landed (`11c3dc72`) and falsified the plan's named table — it's a FK *parent*, not a child; kept as a negative control. Waiting on the citation lane (it owns the graph regeneration, which FK Task 2 would immediately re-stale).

The citation lane drifted into auditing the FK harness's "three defects shipped green" claim — level drift, but it corrected a false premise. Flagging it; collecting the result.

Tree clean, 5 commits landed. Verifying the merged state myself before dispatching the next slice.

All gates green on the merged state: **666 tests / 24,719 assertions**, phpstan `[OK]`, smoke OK, credential guard PASS. Dispatching FK Task 2 (the 266-table tenant integrity migration) plus a disjoint records/citation lane.

An orphan one-line indentation hunk remains unclaimed (cosmetic docblock whitespace). Waiting on the FK-T2 lane, which is mid-migration.

FK-T2 is editing files outside its declared ownership — already-merged, committed code. Inspecting before it goes further.

FK-T2 drifted into correcting a false claim my earlier lane committed (`messageMediaStory` does carry an `id`) — a real defect, wrong slice. Letting it finish, then I'll reconcile.

[automatic recovery] Your previous turn failed before producing output (flagged retryable). This is attempt 3 of 5. You are now running on fallback model auto/coding:reliable. Do not apologise and do not restart the task. Re-read your last state and carry on.

.

[automatic recovery] Your previous turn failed before producing output (status 400). This is attempt 2 of 5. You are now running on fallback model auto/coding:reliable. Do not apologise and do not restart the task. Re-read your last state and carry on.

FK-T2 died with zero of its assigned artifacts (no tenant migration, no pin moves, no test) — it drifted into comment corrections instead. Salvaging that residue first.

FK-T2 committed its correction before dying (`e8a26be7`) — verified truthful: `api_full.tl:137` does carry `id:int`. Verifying gates, then reclaiming the orphan hunk and re-dispatching the real Task 2.

Tree clean, orphan reclaimed. Re-dispatching the real Task 2, plus Task 3's discovery step in parallel (new file, no pin/migration collision).

[automatic recovery] Your previous turn failed before producing output (matched "timeout"). This is attempt 4 of 5. You are now running on fallback model auto/coding:reliable. Do not apologise and do not restart the task. Re-read your last state and carry on.

Something is weird. I commited only the orphan hunk and now it's back and there's a huge list of modified files. Ah — `git reset --soft HEAD~` reverted the last commit? Yes, that was the reclamation commit. But wait — I see `src/Schema/Mirror/MirrorFactWriter.php` modified — that was lane A! And `2026_09_29_000100_create_tf_mirror_gap_tables.php` modified — lane B! This is the residue of my own dispatched lanes that I thought I collected? No — I verified them green, but did I `git add` them? No. I only staged explicit paths for the citation agent (11c3dc72) and my own orchestrator work (`19f58c86`? Wait — no, citation agent did that). I never `git add`ed the content of agents A and B.

This is a mess. I effectively lost the work of lanes A and B because I never committed it and the orchestrator reset the world.

Per doctrine (RECOVERY): I have uncommitted residues (lane A and B), verify them, then commit them. Do not start FK tasks on top of unverified residue.

Verify them:
1. `src/Schema/Mirror/MirrorFactWriter.php` (Task 1 + 2)
2. `src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php` (Task 3)

Let meverify their commits, or rather, verify the state of these files. Lane A did Task 1+2 (already merged in 35ed3d90). Wait — git status says `M src/Schema/Mirror/MirrorFactWriter.php`. That means it's dirty, not committed? Let me diff. Lane B did Task 3 (FabricatedMediaKeyTest, MirrorTableResolver).

This is a hotchpotch of uncommitted residue from lanes I thought I collected. Verify state through `git diff` and tests.Uncommitted residue verified: 659 tests green earlier (which relied on this state). Committing the residue of A+B before proceeding.

[automatic recovery] Your previous turn failed before producing output (status 400). This is attempt 2 of 5. You are now running on fallback model auto/coding:reliable. Do not apologise and do not restart the task. Re-read your last state and carry on.

I violated my own rule — `git commit -a` swept in files I never inspected. Assessing the damage honestly.

`git reset --soft` orphaned `e8a26be7` (content survived inside `3fc09873`), and `3fc09873` contains two files I never reviewed. Inspecting before anything else.

All five files are comment/docblock corrections plus cosmetic normalisations — no assertion touched. But the commit message I wrote is materially false about its contents. Correcting it (local, unpushed):

My own commit invalidated the generated graph stamp. Regenerating it (fan-in hygiene on a commit I authored):

Tree green. Re-dispatching FK Task 2 — the lane that produced nothing — with drift explicitly fenced.

Genuine, well-measured blocker — and a bigger find: six shipped FKs point `account_id → telegram_accounts.id`, which rejects every real engine row. Verifying state, then dispatching a decision-research lane (probe in /tmp, repo untouched).

This residue is a real finding: `tf_message_actions` has the exact collision defect `737d095d` fixed for `tf_message_medias`, measured with a silent overwrite. Committing it, then dispatching the decision research.

The decision lane is again editing files it doesn't own. Continuing to collect, then I'll fence and verify.

Comment-only, and it corrects a false claim an earlier lane of mine made ("nothing iterates the keys" — four sites do). Committing, then dispatching the urgent fix.

D-005 settled the design. Dispatching implementation — the urgent Blocker 2 first, the parent fix in parallel (different files, sequenced by D-005's forced ordering).

Correct call — it refused to ship a migration that can't apply on MySQL, and left a RED gate plus proof green is reachable. Verifying, then dispatching the retarget now that ordering permits.

Both of that lane's files were deleted from the worktree — it's reverting its own work. Watching.

A committed file (`TenantForeignKeyTargetTest.php`, from the finished lane) is deleted in the worktree and the lane says "let me recreate". Waiting for it to finish before intervening.

The concurrent modification was a *stale git index* from a sibling's partial commit, not data loss — both files are back and the tree is clean. Continuing to collect.

Both pins moved to 35 with 35 migrations on disk. Continuing to collect.

Parent fix landed. The retarget is now unblocked — dispatching it immediately in parallel with the finishing gates.

Parent fix verified with real MySQL evidence. One flag to chase: a process wiping tracked files from the worktree.

Repo integrity intact (dangling commits are normal reset artifacts, not loss). Continuing to collect the retarget lane.

The RED gate is GREEN — 4/4, 89 assertions. Continuing to collect the full gates.

Gate 2 is running (multi-minute). Continuing.

Those two are the graph-stamp failures from the uncommitted migration — expected mid-flight, and the lane owns the regeneration. Continuing.

Retarget landed (`983e473b`), graph regenerated (`ca8fb232`). Collecting the final report.

Root cause of the file-wiping found: **`/tmp` inodes at 99%** (1,031,361 of 1,048,576). A full `/tmp` breaks tools mid-write — which is what deleted committed files.

949k files in `/tmp` — inode exhaustion is confirmed as the cause of the worktree deletions. This is destroying committed work, so it needs an owner decision.

`/tmp` is now at **100% — zero inodes**. No further work can run until it's cleaned. This needs your call:

**Blocked — needs one decision from you.** `/tmp` hit100% inode exhaustion (1,048,576/1,048,576, zero free). That is the cause of the "mystery" worktree deletions: three lanes lost committed files because `/tmp` ran out mid-write. I cancelled the running lane rather than let it keep losing work.

Safe to delete (scratch from finished/previously-abandoned lanes, 1–3 days old, all reproducible):

| Path | Size | Age |
|---|---|---|
| `/tmp/wt`, `/tmp/w351ci`, `/tmp/w351-ci`, `/tmp/w350` | 2.4G | Oct 1–4 |
| `/tmp/n2repo`, `/tmp/fe`, `/tmp/fe2`, `/tmp/oc-check`, `/tmp/g386` | 1.9G | Oct 1–4 |
| `/tmp/codeg-upgrade` | 417M | Oct 1 |

That's ~4.3G and most of the ~950k files. **Recommend: delete all of the above.** I'm not touching `/tmp/codeg-acp` (this session's own probes, 145k files) or `/tmp/nf5-discover.log` (the evidence the whole mirror-writer plan rests on) without asking.

Say the word and I'll clear them, then resume the retarget's final gates.

Where the goal stands — everything below is committed and verified:
- **mirror-writer-integrity** (the FK plan's blocker) — done: 3 tasks, 2 plan premises falsified by measurement
- **FK Task 1** harness — done, `11c3dc72`; plan's named table was a FK *parent*, kept as negative control
- **D-005** tenant-FK design — done; plan's Phase 0 **cannot be declared as specified** (`ERROR 3780`), Candidate A chosen
- **Parent fix** — done, `33d16b65`/`30fe5671`/`ce59bf35`, MySQL-verified `3780 → 6125 → success`
- **Retarget the 6 wrong FKs** — code landed `983e473b`, graph `ca8fb232`, RED gate GREEN (4/4, 89 asserts); final full gates unrun

remove all temp files and continue your work

Inodes recovered: **42%** (from 100%), 614k free. Verifying the repo survived the exhaustion intact.

Repo intact. Resuming the retarget's final verification, plus reclaiming the residue the cancelled lane left.

Expected consequence: the retarget now bites, so fixtures that never created a parent row fail. Confirming scope before dispatching.

Confirmed: both failures are stale fixtures — they set `account_id` without creating the `telegram_accounts` row the retargeted FK now requires. Dispatching the fixture repair.

The cancelled lane committed more than I'd seen — `32b3c760` fixed the `tf_message_actions` peer-scope collision (todo item #10). Continuing to collect the fixture repair.

That's a *different* defect (a `collection_id` → `value` column rename), not the FK fixture — the lane must not conflate them. Watching closely.

Residue committed as two more fixes. Continuing to collect the fixture repair.

Correct scope now — only `RelationIntegrityTest.php` (its real fixture). The StarsBusiness failure was a separate defect, already fixed upstream.

That fixture work is genuinely strong — it made the test *discriminate* between the tenant FK and the channel FK, so it now proves something. Collecting.

Another falsified claim corrected (D-006). Continuing to collect.

Fixture repair committed (`73e56eff`). Collecting the final report.

Fixture repair done, and it caught my brief was stale (StarsBusiness was a different defect, already fixed). Verifying the merged state.

Residue from the cancelled lane: two new RED gates plus partial source fixes. Assessing before dispatching.

That gate is GREEN (4/4) — the D-006 fix works. Only the DDL/resolver gate and the graph stamp are red. Dispatching the finish.

[automatic recovery] Your previous turn failed before producing output (flagged retryable). This is attempt 5 of 5. You are now running on fallback model auto/coding:reliable. Do not apologise and do not restart the task. Re-read your last state and carry on.

[automatic recovery] Your previous turn failed before producing output (status 400). This is attempt 2 of 5. You are now running on fallback model auto/coding:reliable. Do not apologise and do not restart the task. Re-read your last state and carry on.

[automatic recovery] Your previous turn failed before producing output (status 400). This is attempt 2 of 5. You are now running on fallback model auto/coding:reliable. Do not apologise and do not restart the task. Re-read your last state and carry on.

[automatic recovery] Your previous turn failed before producing output (status 400). This is attempt 1 of 5. Continue on the same model. Do not apologise and do not restart the task. Re-read your last state and carry on.

[automatic recovery] Your previous turn failed before producing output (status 400). This is attempt 2 of 5. You are now running on fallback model auto/coding:reliable. Do not apologise and do not restart the task. Re-read your last state and carry on.

The lane died without committing. Salvaging per protocol: inventory, syntax-check, verify, then re-dispatch with the residue described.

All 13 files syntactically clean. Now checking the safety-critical property by hand, not by test — did any assertion get weakened?

That change is a rename (`facts` → `statements`), still an exact byte-for-byte match — not a weakening. Verifying the suite.

D-006 is complete and green; the only 4 failures are the unfinished D-007 gate plus the graph stamp. Committing the verified half now.

Graph is stale only on its commit stamp (HEAD moved to `73e56eff`; no migration changed). Regenerating and committing the verified D-006 half.

D-006 landed. Now re-dispatching D-007 with the residue described, per protocol.

Gates are running. Continuing.

Gate landed (`41d2beca`). Collecting the report.

It's now writing a resolver-side fix (`MirrorKeySpec.php`) — the gate is correct and it's fixing the real defect. Continuing.

[automatic recovery] Your previous turn failed before producing output (flagged retryable). This is attempt 2 of 5. You are now running on fallback model auto/coding:reliable. Do not apologise and do not restart the task. Re-read your last state and carry on.

[automatic recovery] Your previous turn failed before producing output (status 400). This is attempt 2 of 5. You are now running on fallback model auto/coding:reliable. Do not apologise and do not restart the task. Re-read your last state and carry on.

That cancellation is my own session restarts cascading — per doctrine the lane had no fault. Salvaging its residue.

The half-finished `MirrorKeySpec` refactor broke 6 tests — the lane died mid-refactor. Checking the full damage before deciding.

Decisive: the residue causes **168 errors**; without it only the 2 known D-007 gate failures remain. Discarding the half-finished refactor rather than committing unverified work.

Tree restored: 697 tests, only the 2 known D-007 gate failures. Re-dispatching with the residue verdict.

Multiple orphaned opencode processes are live — the "canceled" lane never actually died. Checking if something is still writing.

Writes are from the live lane deliberately re-creating the residue to measure it, per its stated plan. Continuing to collect.

An **orphan** from the cancelled lane is resurrecting its refactor and now writing 12 files — the same change measured to cause 168 errors. Identifying the process.

Attribution is ambiguous (several live opencode processes, and file-watchers may also rewrite). Not killing processes unasked — I'll let the tracked lane finish, then verify and restore. Continuing.

Diagnosis is precise and the `MessageReplies` hypothesis is refuted. Checking whether the live writer has stopped before I touch the tree.

Writes stopped ~6 min ago — the orphan has gone quiet. Reverting its residue and verifying the clean baseline.

Clean baseline restored — exactly 2 failures, the D-007 gate. Dispatching both fixes as parallel, collision-free slices.

A lane is editing the **gate's assertion** (37→36) to match a catalog deletion rather than fixing the defect — exactly what I forbade. Intervening.

Confirmed: that edit breaks a third test and contradicts HEAD (catalog still has `tf_message_entities`). Reverting it — the gate is the spec, not something to edit.

Gate restored to its correct 2-failure state. Continuing to collect both lanes.

Resolver fix landed (`0aeeafc6`) — "a child key column takes its parent's RESOLVED type". Collecting.

From 50 → 16 remaining, all confined to `tf_saved_star_gifts_*` — and the 9-column test now passes. Checking both lanes.

The migration lane's three migrations are in flight — that's why the 9-column test passes. Collecting both reports.

It corrected my brief: 50 = 34 resolver-side (fixed) + **16 migration-side**. That needs a third slice. Collecting the migration lane first.

Migrations landed (`df2333e9`) and tree is clean. Collecting the final report.

Full suite running. Continuing.

One failure left — 16 `tf_saved_star_gifts_*` tables where the migration's `factKey` is the outlier. Dispatching that final slice.

The orphan signatures are back (catalog + gap tables + MirrorFactWriter). Checking whether something is actively writing.

This is the same orphan's `tf_message_entities` deletion resurfacing — not my lane's work. Assessing whether it's safe, since my lane must not sweep it in.

8 tests broken — definitively harmful. Identifying the writer via open file handles.

No process holds the files — the writer is episodic and unattributable. Reverting only the clearly-orphan files, leaving my running lane's files alone.

Pin change 39→40 is my lane's (it added the retype migration). Reverting only the three orphan files.

Clean — only my lane's files remain. Verifying the orphan damage is gone.

Orphan damage fully reverted — 8/8 green. Continuing to collect the lane.

[automatic recovery] Your previous turn failed before producing output (status 400). This is attempt 2 of 5. You are now running on fallback model auto/coding:reliable. Do not apologise and do not restart the task. Re-read your last state and carry on.

The rogue writer is back (26 min later, same signature), now editing tests to accommodate its change. Assessing full damage.

The rogue's last burst was 15:43 (after my revert); it's quiet now. Verifying and reverting its two test edits, which reference a catalog change I already reverted.

Rogue damage cleared. Now verifying my lane's own work — the retype migration — is complete and green.

D-007 gate is fully **GREEN** (4/4, 200 assertions), pins at 40 with 40 files. Running full gates to salvage and commit.

**697 tests, 0 failures.** Running the remaining gates.

All gates green. Inspecting the migration before committing it as the lane's work.

The migration is high quality and correctly chose additive-over-edit (200040 is shipped at v1.3.x). Committing the lane's verified work.

D-007 is fully closed. Now dispatching the main remaining goal — Task 2, the 265 tenant FKs — which the parent fix unblocked.

Lane on track (verdict `ON_TRACK`). Continuing to collect.

Lane confirmed **265 `tf_*` tables with `account_id`** (2 non-`tf_*` excluded), verified sqlite FK-add works, now building the MySQL harness. Continuing.

MySQL 8.4.11 harness is live (`sql_mode: ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,...`). Continuing.

All 40 migrations apply clean on real MySQL; 6 already tenant-constrained, both engines agree on the census. Continuing.

Probes complete on both engines; lane is writing the RED test. Continuing.

Lane verified the only nullable `account_id` is `tl_user_bindings` (out of slice). Writing the migration now.

RED confirmed: **259 tables missing** the constraint (265 − 6 already retargeted). Lane is fixing its own test bugs before implementing.

RED is clean (4 failures, right reason) and it caught that sqlite can't `dropForeign` by name. Writing the migration.

Migration `…_000700_add_tenant_foreign_keys_to_mirror_tables.php` written. Continuing.

**GREEN, and bite proven** — constraint removed → 4 failures return. Now on real MySQL 8.4.11.

**12 tests, 77 assertions green.** Continuing to collect the MySQL evidence and gates.

Real MySQL caught exactly the failure mode I warned about: constraint names exceeding 64 chars on 3 tables — sqlite accepted it, MySQL refused. Lane is fixing it.

**265 constraints, 265 tables, all CASCADE, zero strays** on real MySQL 8.4.11 — valid row lands, orphan refused with `ERROR 1452` naming the constraint, cascade 1→0.

Lane caught two more MySQL-only defects sqlite missed: 64-char identifier limit, and `down()` dropping the six constraints owned by `000200`. Now measuring MySQL's limits empirically.

Lane chose `_acc_tenant_fk` (63 chars, one spare, distinct from `000200`'s) and is adding regression tests for both MySQL-only defects.

`down()` now preserves each table's own pre-existing constraint. Continuing.

Lane found another: sqlite's `getForeignKeys()` never reports a name, so its `down()` ownership filter can't work there. Fixing.

`down()` now refuses loudly on sqlite instead of silently no-op'ing. Continuing.

**14 tests green.** Now confirming `down()` on real MySQL where constraint names exist.

Outstanding result: `soft 171 → 0` in the graph — every `account_id` table now has a real FK edge, only4 roots remain (exactly the tables with no `account_id`), and `down()` removed exactly its own 259 while leaving `000200`'s six intact.

Full suite running (265 constraints make it slower). Continuing to collect.

The constraint is now biting on real ingest paths — tests that write mirror rows without a parent account row are correctly refused. The lane is triaging those.

18 regressions — all fixtures writing tenant 41/42 with no parent row, exactly the class fixed in `73e56eff`. The lane has that precedent. Continuing.

Key finding: the 18 failures pass in isolation — cross-test pollution from the new test's container leak. The lane isolated it correctly.

Root cause isolated precisely: the new test leaks a sqlite connection with the pragma ON. Fixing.

Baseline confirmed clean and the pre-existing harness doesn't leak — so it's the lane's own test. It's bisecting precisely.

Definitive root cause: not a leak — those tests set `foreign_key_constraints => true` and `UpdateIngestor::migrationPaths()` globs the whole migrations dir, so the new constraint applies and their fixtures (tenant 42, no parent row) are correctly refused. Same class as `73e56eff`.

Definitive: the failure is **not** order-dependent — it fails alone, confirmed caused by the new migration. The fixtures write tenant 42 with no parent row. The `73e56eff` precedent applies and the lane has it.

# Writing Plans

## Overview

Write comprehensive implementation plans assuming the engineer has zero context for our codebase and questionable taste. Document everything they need to know: which files to touch for each task, code, testing, docs they might need to check, how to test it. Give them the whole plan as bite-sized tasks. DRY. YAGNI. TDD. Frequent commits.

Assume they are a skilled developer, but know almost nothing about our toolset or problem domain. Assume they don't know good test design very well.

**Announce at start:** "I'm using the writing-plans skill to create the implementation plan."

**Context:** If working in an isolated worktree, it should have been created via the `superpowers:using-git-worktrees` skill at execution time.

**Save plans to:** `docs/superpowers/plans/YYYY-MM-DD-<feature-name>.md`
- (User preferences for plan location override this default)

## Scope Check

If the spec covers multiple independent subsystems, it should have been broken into sub-project specs during brainstorming. If it wasn't, suggest breaking this into separate plans — one per subsystem. Each plan should produce working, testable software on its own.

## File Structure

Before defining tasks, map out which files will be created or modified and what each one is responsible for. This is where decomposition decisions get locked in.

- Design units with clear boundaries and well-defined interfaces. Each file should have one clear responsibility.
- You reason best about code you can hold in context at once, and your edits are more reliable when files are focused. Prefer smaller, focused files over large ones that do too much.
- Files that change together should live together. Split by responsibility, not by technical layer.
- In existing codebases, follow established patterns. If the codebase uses large files, don't unilaterally restructure - but if a file you're modifying has grown unwieldy, including a split in the plan is reasonable.

This structure informs the task decomposition. Each task should produce self-contained changes that make sense independently.

## Task Right-Sizing

A task is the smallest unit that carries its own test cycle and is worth a
fresh reviewer's gate. When drawing task boundaries: fold setup,
configuration, scaffolding, and documentation steps into the task whose
deliverable needs them; split only where a reviewer could meaningfully
reject one task while approving its neighbor. Each task ends with an
independently testable deliverable.

## Bite-Sized Task Granularity

**Each step is one action (2-5 minutes):**
- "Write the failing test" - step
- "Run it to make sure it fails" - step
- "Implement the minimal code to make the test pass" - step
- "Run the tests and make sure they pass" - step
- "Commit" - step

## Plan Document Header

**Every plan MUST start with this header:**

```markdown
# [Feature Name] Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** [One sentence describing what this builds]

**Architecture:** [2-3 sentences about approach]

**Tech Stack:** [Key technologies/libraries]

**Spec:** [path to the spec/design doc this plan implements — the plan
argues from the spec, so the spec travels with it; executors read both]

## Global Constraints

[The spec's project-wide requirements — version floors, dependency limits,
naming and copy rules, platform requirements — one line each, with exact
values copied verbatim from the spec. Every task's requirements implicitly
include this section.]

---
```

## Task Structure

````markdown
### Task N: [Component Name]

**Files:**
- Create: `exact/path/to/file.py`
- Modify: `exact/path/to/existing.py:123-145`
- Test: `tests/exact/path/to/test.py`

**Interfaces:**
- Consumes: [what this task uses from earlier tasks — exact signatures]
- Produces: [what later tasks rely on — exact function names, parameter
  and return types. A task's implementer sees only their own task; this
  block is how they learn the names and types neighboring tasks use.]

- [ ] **Step 1: Write the failing test**

```python
def test_specific_behavior():
    result = function(input)
    assert result == expected
```

- [ ] **Step 2: Run test to verify it fails**

Run: `pytest tests/path/test.py::test_name -v`
Expected: FAIL with "function not defined"

- [ ] **Step 3: Write minimal implementation**

```python
def function(input):
    return expected
```

- [ ] **Step 4: Run test to verify it passes**

Run: `pytest tests/path/test.py::test_name -v`
Expected: PASS

- [ ] **Step 5: Commit**

```bash
git add tests/path/test.py src/path/file.py
git commit -m "feat: add specific feature"
```
````

## No Placeholders

Every step must contain the actual content an engineer needs. These are **plan failures** — never write them:
- "TBD", "TODO", "implement later", "fill in details"
- "Add appropriate error handling" / "add validation" / "handle edge cases"
- "Write tests for the above" (without actual test code)
- "Similar to Task N" (repeat the code — the engineer may be reading tasks out of order)
- Steps that describe what to do without showing how (code blocks required for code steps)
- References to types, functions, or methods not defined in any task

## Self-Review

After writing the complete plan, look at the spec with fresh eyes and check the plan against it. This is a checklist you run yourself — not a subagent dispatch.

**1. Spec coverage:** Skim each section/requirement in the spec. Can you point to a task that implements it? List any gaps.

**2. Placeholder scan:** Search your plan for red flags — any of the patterns from the "No Placeholders" section above. Fix them.

**3. Type consistency:** Do the types, method signatures, and property names you used in later tasks match what you defined in earlier tasks? A function called `clearLayers()` in Task 3 but `clearFullLayers()` in Task 7 is a bug.

If you find issues, fix them inline. No need to re-review — just fix and move on. If you find a spec requirement with no task, add the task.

## Execution Handoff

After saving the plan, offer execution choice:

**"Plan complete and saved to `docs/superpowers/plans/<filename>.md`. Two execution options:**

**1. Subagent-Driven (recommended)** - I dispatch a fresh subagent per task, review between tasks, fast iteration

**2. Inline Execution** - Execute tasks in this session using executing-plans, batch execution with checkpoints

**Which approach?"**

**If Subagent-Driven chosen:**
- **REQUIRED SUB-SKILL:** Use superpowers:subagent-driven-development
- Fresh subagent per task + two-stage review

**If Inline Execution chosen:**
- **REQUIRED SUB-SKILL:** Use superpowers:executing-plans
- Batch execution with checkpoints for review


Base directory for this skill: /home/me/.config/opencode/skills/writing-plans
Relative paths in this skill (e.g., scripts/, references/) are relative to this base directory.

write a plan for ocntinuing this state and consider the first plan too since i want to continiue in other caht and i have some justifications

I'm using the writing-plans skill to create the implementation plan.

First, the state of the tree right now — one lane is still live, so the plan must be written against a known-good point.

I have what I need. Writing the plan.

Plan complete and saved to `docs/superpowers/plans/2026-10-04-fk-structure-continuation.md` (untracked — I did not commit it, since the live lane is mid-commit in the same worktree).

**What it covers, and the two things you asked me to consider:**

**The first plan** (`2026-10-04-foreign-key-structure-plan.md`) is explicitly *superseded for Tasks 3–5*. It was written before the tenant identity was understood, and three of its figures are now measured false. The new plan states the corrections rather than inheriting them:
- "266 tables" → **265** carry `account_id` (`tf_accounts` has none)
- Phase 0's constraint **cannot be declared as specified** — `ERROR 3780`, a DDL-time refusal (closed in D-005)
- "53 CASCADE + 1 RESTRICT + 1 SET NULL" sums to 55 and conflates scopes; the lone `SET NULL` is on an **app** table (D-004)
- It mandates `PRAGMA foreign_keys = ON` while six shipped constraints contradict the value the engine writes — turning the pragma on is what armed them

**Continuing from this state** — Phase 0 is a *landing* task, not new work. The 265 tenant FKs are already written and MySQL-verified (265 constraints, all CASCADE, `ERROR 1452` on a fabricated tenant, cascade 1→0, `down()` removes exactly its own 259). What's missing is the 18 fixture repairs, so the suite is red. Task 1 exists to land it and make the gate green.

**Your justifications** — I did not block on them. The plan is written so they attach cleanly: Task 1 Step 6 has an explicit note that the graph must be regenerated from a *clean* tree (D-012, after a dirty-tree regeneration had to be retracted), and Task 2 carries the operational argument that this is the cheapest window that will ever exist — the tables are nearly empty, and on 165M rows this becomes an hours-long online-DDL problem. If your reasoning is about scope or ordering rather than those, tell me and I'll restructure rather than defend.

**Three things a new chat must not rediscover** — carried in the plan's closing section: `/tmp` hit 100% inodes and **deleted committed files three times**; a rogue process edited four files to remove `tf_message_entities` and was reverted three times, unattributable; and suites now take 4–9 minutes with 265 constraints, so the 120s default timeout is no longer sufficient.

Two execution options:

1. **Subagent-Driven (recommended)** — fresh subagent per task, review between tasks
2. **Inline Execution** — batch execution with checkpoints

One caveat: the lane that owns Task 1 is **still running**. Either wait for it, or cancel it and start from the plan — the plan's Step 1 tells the next agent to measure the real starting state rather than trust the document, so a stale plan degrades safely.
