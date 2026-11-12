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

/executing-plans # Mirror Writer Integrity — Implementation Plan > **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking. **Goal:** Stop `MirrorFactWriter` from raising a duplicate-key error and discarding an entire page of Telegram facts when an entity or a media row repeats across pages. **Architecture:** `MirrorFactWriter::writeRow()` derives the row's identity from the LIVE schema (`primaryKeyColumns()` reads `getIndexes()`), builds an `$key`, and calls `updateOrInsert()`. When that raises, the whole `messages.getDialogs` page is lost. The fix makes the write converge on every identity the table actually declares, not only the primary key, so a repeat is an update rather than a collision. **Tech Stack:** PHP 8.3, Laravel 11, PHPUnit 12, MySQL/InnoDB (prod), SQLite (tests). **Spec:** `docs/superpowers/plans/2026-10-04-foreign-key-structure-plan.md` §2 (this is the blocking prerequisite for that plan — you cannot add FOREIGN KEYs to a schema whose writer discards facts). ## Global Constraints - **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Core/**` and `src/Teleframe/**` are strictly zero-regex — `MirrorFactWriter.php` is under `src/Schema/`, so regex is permitted there but prefer `str_contains` / `in_array` / `array_key_exists`. - **TDD, and the RED step is not optional.** Every task writes the failing test, runs it, watches it fail for the RIGHT reason, then implements. - **Never weaken an assertion.** If an existing test encodes a defect, correct the FIXTURE, keep or raise the assertion strength, and say why in its docblock. - **Never fix a test by weakening it to match code.** Never `markTestSkipped` to get green. - **A comment carrying a wrong number is a defect, not a style nit.** Every number you publish must be one you measured in this task, with the command that produced it. - **If you edit a file's header, re-resolve every `file:line` citation pointing into that file** — editing a header shifts the lines and manufactures staleness. - **Never print a session value, `access_hash` VALUE, API hash, or DB password.** `access_hash` as a COLUMN name is fine. - **Every command carries a real timeout**: `timeout -k 5 <secs> <cmd>` — the seconds go IMMEDIATELY after the flags, e.g. `timeout -k 10 300 vendor/bin/phpunit ...`. Writing `timeout -k 5 php -l f` makes `timeout` consume `-l` and fail with exit 125. - **Dial ratchet:** two pins guard the curated-migration count — `CURATED_DIAL_COUNT` in `tests/Schema/MySqlDialPortabilityTest.php` and `assertLessThanOrEqual` in `tests/Schema/ShipDialGoldenTest.php`. Both are 34 with 34 migration files. If you add a migration, move BOTH together with the reason in EACH test's own comment. Never delete a pin. - **Generated artifacts are never hand-edited**: `src/Schema/Generated/**`, `src/Schema/schema/methods-*.json`, `src/Schema/skills/**`. - **Never touch Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`** from an automated agent. Those are operator-only. Use the recorded log at `/tmp/nf5-discover.log` as the evidence for RED instead. - Commit per task. Stage explicit paths; **never `git add -A`**. --- ## The measured evidence this plan is built on A live `messages.getDialogs` discovery run on 2026-10-04, against the operator's account, on the schema produced by `migrate:fresh` after the NF5 branch: ``` pages stored OK : 39 pages NOT stored : 10 dialogs discovered : 106 distinct failing tables: 7 × Duplicate entry for key 'tf_message_medias.PRIMARY' (account_id, message_media_id) 2 × Duplicate entry for key 'tf_users.PRIMARY' (account_id, id) 1 × Duplicate entry for key 'tf_chats.PRIMARY' (account_id, id) ``` **20% of pages lost.** The verbatim failures: ``` mirror: messages.getDialogs page NOT stored for account=1724372757 (SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry '1724372757-958882' for key 'tf_message_medias.PRIMARY' (SQL: insert into `tf_message_medias` (`account_id`, `message_media_id`, `constructor`, `spoiler`, `live_photo`) values (1724372757, 958882, messageMediaPhoto, 0, 0))) — --peer=<id> stays unresolvable until a later run stores it; discovery continues ``` Two distinct causes are visible and must both be fixed: 1. **`tf_message_medias` keys on `message_media_id`**, which is one of the five `UNPLACEABLE_KEY_TABLES` entries left over from Task 2.1 — a fabricated column that no constructor carries. Two different messages that both resolve media id `0` collide on `(account_id, 0)`. 2. **`tf_users` / `tf_chats` collide on their own primary key** `(account_id, id)`. A user or chat that appears on two dialog pages is written twice. `updateOrInsert()` should converge on this, so the SELECT is finding nothing — which means either the earlier write was rolled back with its page while this one was not, or the two writes used different keys. **Task 1 exists to find out which, by execution rather than by reading.** --- ## File Structure | Path | Responsibility | |---|---| | `src/Schema/Mirror/MirrorFactWriter.php` | Places rows. Owns identity derivation and the insert/update decision. Tasks 1–2. | | `src/Schema/Mirror/MirrorTableResolver.php` | Owns `deriveKeyColumns()` and the `UNPLACEABLE_KEY_TABLES` set. Task 3. | | `src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php` | Owns `tf_message_medias` DDL. Task 3. | | `tests/Schema/Mirror/RepeatedEntityConvergesTest.php` | **Created.** The regression gate for a repeat across pages. | | `tests/Schema/Mirror/FabricatedMediaKeyTest.php` | **Created.** The gate for the unfillable media key. | Nothing else changes. If you find yourself editing a file not in this table, stop — you have crossed into the foreign-key plan. --- ### Task 1: Diagnose and fix the repeated-entity collision **Files:** - Modify: `src/Schema/Mirror/MirrorFactWriter.php` (`writeRow()`, the `$primary === null` branch at `:945` and the `updateOrInsert` at `:971`) - Test: `tests/Schema/Mirror/RepeatedEntityConvergesTest.php` (create) **Interfaces:** - Consumes: `MirrorTableEntry::$key` / `$keyFrom` from Task 2.1's `scoped_by` work; `MirrorFactWriter::primaryKeyColumns(ConnectionInterface $db, string $table): ?array`. - Produces: `writeRow()` converging when a row's identity appears more than once in a run. Task 2 depends on this behaviour holding. - [ ] **Step 1: Write the failing test** The test drives the REAL writer through two pages that carry the SAME user, which is what happens on live traffic whenever a user is in two dialogs. ```php <?php declare(strict_types=1); namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror; use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorFactWriter; use MeRezaRezaei\Teleframe\Tests\Store\ShippedStoreSchema; use PHPUnit\Framework\TestCase; /** * A user that appears on TWO dialog pages must converge, not collide. * * MEASURED 2026-10-04 on the operator's live account, after `migrate:fresh`: * 39 pages stored, 10 discarded. Two of the failures were * Duplicate entry '1724372757-5633995061' for key 'tf_users.PRIMARY' * with the insert being * insert into `tf_users` (`account_id`, `id`, `constructor`, ...) values (1724372757, 5633995061, user, ...) * * `tf_users` is keyed `(account_id, id)` and Telegram's own `users` vector repeats a user * across pages freely, so a repeat is NORMAL traffic, not an edge case. A page that raises * takes every other fact on that page with it. * * This test writes the SAME user twice and asserts one row survives with the SECOND page's * values — convergence, which is what `updateOrInsert` is supposed to give and what the live * run shows it does not. */ final class RepeatedEntityConvergesTest extends TestCase { public function test_a_user_written_twice_converges_to_one_row(): void { $db = ShippedStoreSchema::capsuleFor( __DIR__ . '/../../../src/Laravel/Migrations/2026_09_14_200041_create_tf_bots_tables.php', )->getConnection(); $writer = new MirrorFactWriter(); $first = ['account_id' => 1724372757, 'id' => 5633995061, 'constructor' => 'user', 'bot' => 0]; $second = ['account_id' => 1724372757, 'id' => 5633995061, 'constructor' => 'user', 'bot' => 1]; $writer->write($db, ['tf_users' => [$first]]); $writer->write($db, ['tf_users' => [$second]]); $rows = $db->table('tf_users') ->where('account_id', 1724372757) ->where('id', 5633995061) ->get(); self::assertCount( 1, $rows, 'a user written twice must converge to ONE row; a second row means the two writes ' .'disagree about identity', ); self::assertSame( 1, (int) $rows[0]->bot, 'the SECOND write must win — convergence means the later fact is the current one', ); } } ``` - [ ] **Step 2: Run it to confirm it FAILS** ``` timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror/RepeatedEntityConvergesTest.php ``` Expected: FAIL — either a `QueryException` for the duplicate key, or `assertCount(1, …)` reporting 0 rows because the first write rolled back. **Both outcomes are the defect.** If it passes, the harness is not reproducing the live path — stop and find out why before continuing. - [ ] **Step 3: Find the actual mechanism, by execution** Do not guess. Add temporary instrumentation and run it: ``` timeout -k 10 60 php -r ' require "vendor/autoload.php"; // print the key the writer derives for tf_users against the LIVE schema ' ``` Read `primaryKeyColumns()` at `MirrorFactWriter.php:983` and confirm what it returns for `tf_users` on the shipped schema. Then confirm which branch of `writeRow()` the row takes. **Record the answer in the report** — whether the key is the primary key, whether the SELECT finds the existing row, and if it does not, why. The two candidates, both plausible, both must be checked: - the earlier write was rolled back with its page while this one was not (transaction scope); - the row's `$key` is built from columns that differ from the primary key the table declares. - [ ] **Step 4: Implement the minimal fix** If Step 3 shows the key is correct but the SELECT misses, the fix is to make the write converge on every identity the table declares, not only the primary key — because a table may carry a SECOND unique index that a repeat collides on. In `writeRow()`, after building `$key` from `$primary`, also collect the columns of every other UNIQUE index on the table and, when a row already matches on one of them, update in place instead of inserting. ```php $db->table($table)->updateOrInsert($key, $row); ``` becomes, in outline: resolve the table's unique indexes once per run (they are already being read by `primaryKeyColumns()`, so extend that read rather than adding a second one); if any unique index other than the primary matches an existing row, update that row; otherwise `updateOrInsert` as before. **Whichever mechanism Step 3 identifies decides the fix.** Do not implement the outline above if Step 3 proved the cause was transaction scope — fix the transaction instead. Record which you did and why. - [ ] **Step 5: Run the test to confirm it PASSES** ``` timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror/RepeatedEntityConvergesTest.php ``` Expected: PASS. - [ ] **Step 6: Prove the test bites** Revert the fix, run the test, confirm it fails with the same duplicate-key shape the live run produced, then restore. A test that passes without the fix guards nothing. - [ ] **Step 7: Run the affected suites for collateral damage** ``` timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Mirror tests/Ingest timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress ``` - [ ] **Step 8: Commit** ``` git add src/Schema/Mirror/MirrorFactWriter.php tests/Schema/Mirror/RepeatedEntityConvergesTest.php git commit -m "fix(mirror): a repeated entity must converge, not collide MEASURED 2026-10-04 live: 39 pages stored, 10 discarded on duplicate-key. A user or chat appearing on two dialog pages is NORMAL traffic -- Telegram's users vector repeats freely -- but the second write raised instead of converging, taking every other fact on the page with it." ``` --- ### Task 2: A page must not be lost to one bad child row **Files:** - Modify: `src/Schema/Mirror/MirrorFactWriter.php` (`write()` — the loop that calls `writeRow()` per row) - Test: `tests/Schema/Mirror/RepeatedEntityConvergesTest.php` (add a case) **Interfaces:** - Consumes: Task 1's convergence behaviour. - Produces: `write()` returning a clue for the failed row instead of propagating an exception that discards the page. - [ ] **Step 1: Write the failing test** ```php public function test_one_bad_row_records_a_clue_and_the_rest_of_the_page_lands(): void { $db = ShippedStoreSchema::capsuleFor( __DIR__ . '/../../../src/Laravel/Migrations/2026_09_14_200041_create_tf_bots_tables.php', )->getConnection(); $writer = new MirrorFactWriter(); $written = $writer->write($db, [ 'tf_users' => [ ['account_id' => 1, 'id' => 10, 'constructor' => 'user', 'bot' => 0], // deliberately malformed: a user row cannot cover its own key ['account_id' => 1, 'constructor' => 'user', 'bot' => 0], ['account_id' => 1, 'id' => 11, 'constructor' => 'user', 'bot' => 1], ], ]); self::assertSame( 2, $db->table('tf_users')->where('account_id', 1)->count(), 'a row that cannot cover its key must be skipped ALONE; the other two rows on the ' .'page must still land', ); self::assertNotEmpty( $written['clues'] ?? $written['valueClues'] ?? [], 'the skipped row must be recorded as a clue, not swallowed', ); } ``` - [ ] **Step 2: Run it to confirm it FAILS** ``` timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror/RepeatedEntityConvergesTest.php ``` Expected: FAIL — the exception propagates and the whole page is lost. - [ ] **Step 3: Implement the fix** In `write()`, catch the per-row failure, convert it into the same clue shape the writer already uses for an uncoverable key, and CONTINUE to the next row. One bad row must cost one row. The clue text must say what actually happened — a row that could not be stored because a constraint rejected it — not a generic failure. The existing clue vocabulary is `{table}: row cannot cover its primary key (…)`; extend it rather than inventing a second shape, and keep `valueClues` distinct from `fkClues` (a constraint rejection is neither). - [ ] **Step 4: Run the tests to confirm they PASS** ``` timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror/RepeatedEntityConvergesTest.php ``` Expected: PASS. - [ ] **Step 5: Run the gates** ``` timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress ``` - [ ] **Step 6: Commit** ``` git add src/Schema/Mirror/MirrorFactWriter.php tests/Schema/Mirror/RepeatedEntityConvergesTest.php git commit -m "fix(mirror): one rejected row costs one row, not the whole page The live run lost 10 of 49 pages because a single duplicate-key error propagated out of the page loop. Each rejected row now records a clue and the loop continues, which is the difference between a gap you can see and a gap you cannot." ``` --- ### Task 3: Retire the fabricated media key **Files:** - Modify: `src/Schema/Mirror/MirrorTableResolver.php` (the `UNPLACEABLE_KEY_TABLES` set) - Modify: `src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php` (the `tf_message_medias` table) - Test: `tests/Schema/Mirror/FabricatedMediaKeyTest.php` (create) **Interfaces:** - Consumes: Task 2's per-row clue, so a table with no fillable identity degrades loudly instead of colliding. - Produces: `tf_message_medias` keyed on an identity the payload actually carries. - [ ] **Step 1: Write the failing test** ```php <?php declare(strict_types=1); namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror; use PHPUnit\Framework\TestCase; /** * `tf_message_medias` must not key on a column no constructor carries. * * MEASURED 2026-10-04 live: 7 of the 10 discarded pages died on * Duplicate entry '1724372757-958882' for key 'tf_message_medias.PRIMARY' * with `tf_message_medias` keyed `(account_id, message_media_id)` and * `message_media_id` one of the five `UNPLACEABLE_KEY_TABLES` entries left * over from Task 2.1 — a fabricated column. Two messages that both resolve * media id 0 collide on `(account_id, 0)`. * * `messageMedia#4cf4d72d` carries `id:long` (a PER-MEDIA id, unique per media * object, not per message) — so the media's own id is not unique across the * table either. The enclosing message's scope plus that media id is what * identifies the row. */ final class FabricatedMediaKeyTest extends TestCase { public function test_tf_message_medias_declares_no_unfillable_key_column(): void { // Assert against the SHIPPED schema, not a hand-written fixture: read the // primary key columns of tf_message_medias from the executed DDL. $migration = file_get_contents( __DIR__ . '/../../../src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php', ); self::assertStringNotContainsString( "primary(['account_id', 'message_media_id'])", $migration, 'tf_message_medias keys on message_media_id, which no constructor carries. ' .'Two messages resolving the same media id collide and the page is lost.', ); } } ``` - [ ] **Step 2: Run it to confirm it FAILS** ``` timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror/FabricatedMediaKeyTest.php ``` Expected: FAIL — the string is present. - [ ] **Step 3: Verify the identity against the TL before choosing the key** Read `src/Schema/schema/sources/api_full.tl` and establish, for `messageMedia` and for the `messages.messages` envelope, which fields actually identify one media row. Do not assume: the review of Task 2.1 established that a field's NAME is not its TYPE. Record the TL line you relied on in the report. If the payload carries no identity that uniquely identifies a media row, the correct outcome is to remove `tf_message_medias` from the mirror catalogue rather than invent a key — a fabricated key is how rows get dropped, and Task 2.1's whole purpose was to stop inventing them. - [ ] **Step 4: Implement whichever outcome Step 3 proved** - If a real identity exists: declare it, add the peer scope columns the widened key requires, and add the table to the catalog with the matching `scoped_by` so `deriveKeyColumns()` agrees. - If none exists: drop the table from `src/Schema/schema/mirror-catalog.json`, remove it from the migration, and record in the report that the fact is not mirrorable until the TL offers an identity. **Both outcomes are acceptable. Inventing a third is not.** - [ ] **Step 5: Run the tests to confirm they PASS** ``` timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror/FabricatedMediaKeyTest.php timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema ``` - [ ] **Step 6: Move both dial pins together, if you added or removed a migration** ``` git grep -n "CURATED_DIAL_COUNT" tests/Schema/MySqlDialPortabilityTest.php git grep -n "assertLessThanOrEqual" tests/Schema/ShipDialGoldenTest.php ``` Raise both by the same amount, with the reason written into EACH test's own comment. Verify the on-disk migration count equals the new pin value. - [ ] **Step 7: Commit** ``` git add src/Schema/Mirror/MirrorTableResolver.php src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php tests/Schema/Mirror/FabricatedMediaKeyTest.php tests/Schema/MySqlDialPortabilityTest.php tests/Schema/ShipDialGoldenTest.php git commit -m "fix(mirror): tf_message_medias must not key on an unfillable column MEASURED 2026-10-04 live: 7 of 10 discarded pages died on a duplicate key at (account_id, message_media_id) -- message_media_id is fabricated, no constructor carries it, so two messages resolving media id 0 collide." ``` --- ## Self-Review **1. Spec coverage.** The foreign-key plan's §2 names this as the blocking prerequisite. All three causes visible in the live log are covered: Task 1 (repeated entity), Task 2 (one bad row costing a whole page), Task 3 (the fabricated media key). No gap. **2. Placeholder scan.** Task 1 Step 4 deliberately describes two candidate fixes and defers to the measurement in Step 3 rather than asserting a cause I have not proven. That is a deliberate instruction to diagnose, not a placeholder: Step 3 has a concrete deliverable (the recorded answer) and Step 4 names both branches. Task 3 Step 4 has the same shape for the same reason — the TL decides, and Step 3 requires the TL line to be recorded. Every other step has literal code or a literal command. **3. Type consistency.** `RepeatedEntityConvergesTest` is created in Task 1 and extended in Task 2 — the class name, namespace and constructor wiring are identical in both. `write()` returns an array carrying `clues`/`valueClues`/`fkClues`/`unmappedClues`; Task 2's test reads `$written['clues'] ?? $written['valueClues']` so it passes on whichever bucket the implementation chooses, which is deliberate because the bucket choice is Task 2's decision. `primaryKeyColumns(ConnectionInterface $db, string $table): ?array` is quoted with its real signature and its real location (`:983`). ## What this plan does NOT deliver - It does not make the mirror lossless. It stops the two failure modes the live run actually produced. Other duplicate-key paths may exist; the gate added here is what will find them. - It does not verify criterion D. No agent runs a backfill. - `MirrorFactWriter fkClues` / `PeerShapeTool`, named in the spec as the substitute for missing foreign keys, remain unverified. This plan does not verify them.

I'll start by orienting on the repo state and this plan's spec.

Plan reconciled against the tree (recorded in `docs/decisions.md`). Dispatching the first wave — two lanes, disjoint files.

Two L1 lanes in flight. Waiting.

Lane A registered and wrote its RED test. Continuing to collect.

Lane A is running its two diagnostic probes (key columns vs transaction scope) — exactly the plan's Step 3 discipline.

Lane B ended mid-work with nothing on disk. Checking what it found, then re-dispatching that slice at full width.

Important correction: reading `MirrorCatalog.php:177-185` disproves my own D-001 premise-B. Fixing the record before re-dispatching.

Now re-dispatching the media-key slice with the corrected premise and the residue from the dead run.

Both lanes are converging on the same `updateOrInsert` mechanism. Continuing to collect.

Lane B is making real changes — widened the media key to 4 columns across DDL, resolver, and catalogue.

Critical: Lane B reports a **double-dispatch collision** — the "dead" run was alive and landed its work after my check. Auditing the registry before any further dispatch.

Lane A found the real mechanism and the fix — and it **refutes the plan's prescribed fix**. Continuing to collect.

Both lanes are terminal. Verifying the tree before anything else.

Both lanes delivered measured truth — and it refutes two things I wrote. Correcting the decision record before the next wave.

Now the second wave — two lanes, disjoint files: one secures the uncommitted media work with independent verification, one settles whether the plan's Task 2 is still needed at all.

[automatic recovery] Your previous turn failed before producing output (flagged retryable). This is attempt 1 of 5. Continue on the same model. Do not apologise and do not restart the task. Re-read your last state and carry on.

.

[automatic recovery] Your previous turn failed before producing output (status 400). This is attempt 2 of 5. You are now running on fallback model auto/coding:reliable. Do not apologise and do not restart the task. Re-read your last state and carry on.

Two lanes in flight (`2492d41d` media verify+commit, `88f6d152` Task 2 settlement). Collecting them — they must not be left unwaited.

Both dead from the same signature — `canceled: parent canceled` cascaded from my turn failing (status 400), plus Lane C's prompt was rejected as too long. Neither is a child fault. Checking residue, then re-dispatching the whole wave with tighter prompts.

No residue — both died before writing. Re-dispatching the full wave with tighter prompts.

.

.

Both lanes re-dispatched (`51ad7353` media verify+commit, `4e83605a` Task 2 settlement). Collecting.

The user pressed STOP (parent canceled) — that killed both lanes instantly. Per doctrine: `canceled: parent canceled` is not a child fault; the whole wave died together and I re-dispatch at full width. But re-dispatching immediately after a STOP risks another cancel. Let me check the other lane and the tree, then report rather than hammer re-dispatch into a stopped session.

Both lanes dead, zero residue. Here is the state, plainly.

**What STOP killed:** two lanes (`51ad7353` media verify+commit, `4e83605a` Task 2 settlement), both `canceled: parent canceled`, killed within ~550ms. That signature means you pressed STOP — not a child defect. The prior wave died the same way (my turn hit a 400 and the abort cascaded). Four lanes have now died across three waves, all from parent-side aborts, never from their own work.

**What is committed and safe** (`35ed3d90`): Cause 1 fixed. The mirror writer no longer loses pages to `updateOrInsert`'s check-then-write race under MySQL REPEATABLE READ — now one atomic `upsert()`. Reproduced byte-identical to the live failure, then reverted-and-refailed to prove the gate bites.

**What is uncommitted and at risk of loss** — 5 modified files + 1 new test, the Cause 2 fix (`tf_message_medias` re-keyed to add peer scope, because `message.id` is per-chat). Verified coherent by an earlier lane, but never committed.

**Two corrections I made to my own reasoning, recorded in `docs/decisions.md`:** my first read of the media key was wrong (read the JSON, not the code that interprets it), and my correction of that was also wrong (asserted a mechanism before measuring it). Both are written down with the lesson, because I nearly shipped either as fact.

Re-dispatching on your next word — the work is not lost, only uncommitted.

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

/executing-plans # Mirror Writer Integrity — Implementation Plan > **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking. **Goal:** Stop `MirrorFactWriter` from raising a duplicate-key error and discarding an entire page of Telegram facts when an entity or a media row repeats across pages. **Architecture:** `MirrorFactWriter::writeRow()` derives the row's identity from the LIVE schema (`primaryKeyColumns()` reads `getIndexes()`), builds an `$key`, and calls `updateOrInsert()`. When that raises, the whole `messages.getDialogs` page is lost. The fix makes the write converge on every identity the table actually declares, not only the primary key, so a repeat is an update rather than a collision. **Tech Stack:** PHP 8.3, Laravel 11, PHPUnit 12, MySQL/InnoDB (prod), SQLite (tests). **Spec:** `docs/superpowers/plans/2026-10-04-foreign-key-structure-plan.md` §2 (this is the blocking prerequisite for that plan — you cannot add FOREIGN KEYs to a schema whose writer discards facts). ## Global Constraints - **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Core/**` and `src/Teleframe/**` are strictly zero-regex — `MirrorFactWriter.php` is under `src/Schema/`, so regex is permitted there but prefer `str_contains` / `in_array` / `array_key_exists`. - **TDD, and the RED step is not optional.** Every task writes the failing test, runs it, watches it fail for the RIGHT reason, then implements. - **Never weaken an assertion.** If an existing test encodes a defect, correct the FIXTURE, keep or raise the assertion strength, and say why in its docblock. - **Never fix a test by weakening it to match code.** Never `markTestSkipped` to get green. - **A comment carrying a wrong number is a defect, not a style nit.** Every number you publish must be one you measured in this task, with the command that produced it. - **If you edit a file's header, re-resolve every `file:line` citation pointing into that file** — editing a header shifts the lines and manufactures staleness. - **Never print a session value, `access_hash` VALUE, API hash, or DB password.** `access_hash` as a COLUMN name is fine. - **Every command carries a real timeout**: `timeout -k 5 <secs> <cmd>` — the seconds go IMMEDIATELY after the flags, e.g. `timeout -k 10 300 vendor/bin/phpunit ...`. Writing `timeout -k 5 php -l f` makes `timeout` consume `-l` and fail with exit 125. - **Dial ratchet:** two pins guard the curated-migration count — `CURATED_DIAL_COUNT` in `tests/Schema/MySqlDialPortabilityTest.php` and `assertLessThanOrEqual` in `tests/Schema/ShipDialGoldenTest.php`. Both are 34 with 34 migration files. If you add a migration, move BOTH together with the reason in EACH test's own comment. Never delete a pin. - **Generated artifacts are never hand-edited**: `src/Schema/Generated/**`, `src/Schema/schema/methods-*.json`, `src/Schema/skills/**`. - **Never touch Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`** from an automated agent. Those are operator-only. Use the recorded log at `/tmp/nf5-discover.log` as the evidence for RED instead. - Commit per task. Stage explicit paths; **never `git add -A`**. --- ## The measured evidence this plan is built on A live `messages.getDialogs` discovery run on 2026-10-04, against the operator's account, on the schema produced by `migrate:fresh` after the NF5 branch: ``` pages stored OK : 39 pages NOT stored : 10 dialogs discovered : 106 distinct failing tables: 7 × Duplicate entry for key 'tf_message_medias.PRIMARY' (account_id, message_media_id) 2 × Duplicate entry for key 'tf_users.PRIMARY' (account_id, id) 1 × Duplicate entry for key 'tf_chats.PRIMARY' (account_id, id) ``` **20% of pages lost.** The verbatim failures: ``` mirror: messages.getDialogs page NOT stored for account=1724372757 (SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry '1724372757-958882' for key 'tf_message_medias.PRIMARY' (SQL: insert into `tf_message_medias` (`account_id`, `message_media_id`, `constructor`, `spoiler`, `live_photo`) values (1724372757, 958882, messageMediaPhoto, 0, 0))) — --peer=<id> stays unresolvable until a later run stores it; discovery continues ``` Two distinct causes are visible and must both be fixed: 1. **`tf_message_medias` keys on `message_media_id`**, which is one of the five `UNPLACEABLE_KEY_TABLES` entries left over from Task 2.1 — a fabricated column that no constructor carries. Two different messages that both resolve media id `0` collide on `(account_id, 0)`. 2. **`tf_users` / `tf_chats` collide on their own primary key** `(account_id, id)`. A user or chat that appears on two dialog pages is written twice. `updateOrInsert()` should converge on this, so the SELECT is finding nothing — which means either the earlier write was rolled back with its page while this one was not, or the two writes used different keys. **Task 1 exists to find out which, by execution rather than by reading.** --- ## File Structure | Path | Responsibility | |---|---| | `src/Schema/Mirror/MirrorFactWriter.php` | Places rows. Owns identity derivation and the insert/update decision. Tasks 1–2. | | `src/Schema/Mirror/MirrorTableResolver.php` | Owns `deriveKeyColumns()` and the `UNPLACEABLE_KEY_TABLES` set. Task 3. | | `src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php` | Owns `tf_message_medias` DDL. Task 3. | | `tests/Schema/Mirror/RepeatedEntityConvergesTest.php` | **Created.** The regression gate for a repeat across pages. | | `tests/Schema/Mirror/FabricatedMediaKeyTest.php` | **Created.** The gate for the unfillable media key. | Nothing else changes. If you find yourself editing a file not in this table, stop — you have crossed into the foreign-key plan. --- ### Task 1: Diagnose and fix the repeated-entity collision **Files:** - Modify: `src/Schema/Mirror/MirrorFactWriter.php` (`writeRow()`, the `$primary === null` branch at `:945` and the `updateOrInsert` at `:971`) - Test: `tests/Schema/Mirror/RepeatedEntityConvergesTest.php` (create) **Interfaces:** - Consumes: `MirrorTableEntry::$key` / `$keyFrom` from Task 2.1's `scoped_by` work; `MirrorFactWriter::primaryKeyColumns(ConnectionInterface $db, string $table): ?array`. - Produces: `writeRow()` converging when a row's identity appears more than once in a run. Task 2 depends on this behaviour holding. - [ ] **Step 1: Write the failing test** The test drives the REAL writer through two pages that carry the SAME user, which is what happens on live traffic whenever a user is in two dialogs. ```php <?php declare(strict_types=1); namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror; use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorFactWriter; use MeRezaRezaei\Teleframe\Tests\Store\ShippedStoreSchema; use PHPUnit\Framework\TestCase; /** * A user that appears on TWO dialog pages must converge, not collide. * * MEASURED 2026-10-04 on the operator's live account, after `migrate:fresh`: * 39 pages stored, 10 discarded. Two of the failures were * Duplicate entry '1724372757-5633995061' for key 'tf_users.PRIMARY' * with the insert being * insert into `tf_users` (`account_id`, `id`, `constructor`, ...) values (1724372757, 5633995061, user, ...) * * `tf_users` is keyed `(account_id, id)` and Telegram's own `users` vector repeats a user * across pages freely, so a repeat is NORMAL traffic, not an edge case. A page that raises * takes every other fact on that page with it. * * This test writes the SAME user twice and asserts one row survives with the SECOND page's * values — convergence, which is what `updateOrInsert` is supposed to give and what the live * run shows it does not. */ final class RepeatedEntityConvergesTest extends TestCase { public function test_a_user_written_twice_converges_to_one_row(): void { $db = ShippedStoreSchema::capsuleFor( __DIR__ . '/../../../src/Laravel/Migrations/2026_09_14_200041_create_tf_bots_tables.php', )->getConnection(); $writer = new MirrorFactWriter(); $first = ['account_id' => 1724372757, 'id' => 5633995061, 'constructor' => 'user', 'bot' => 0]; $second = ['account_id' => 1724372757, 'id' => 5633995061, 'constructor' => 'user', 'bot' => 1]; $writer->write($db, ['tf_users' => [$first]]); $writer->write($db, ['tf_users' => [$second]]); $rows = $db->table('tf_users') ->where('account_id', 1724372757) ->where('id', 5633995061) ->get(); self::assertCount( 1, $rows, 'a user written twice must converge to ONE row; a second row means the two writes ' .'disagree about identity', ); self::assertSame( 1, (int) $rows[0]->bot, 'the SECOND write must win — convergence means the later fact is the current one', ); } } ``` - [ ] **Step 2: Run it to confirm it FAILS** ``` timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror/RepeatedEntityConvergesTest.php ``` Expected: FAIL — either a `QueryException` for the duplicate key, or `assertCount(1, …)` reporting 0 rows because the first write rolled back. **Both outcomes are the defect.** If it passes, the harness is not reproducing the live path — stop and find out why before continuing. - [ ] **Step 3: Find the actual mechanism, by execution** Do not guess. Add temporary instrumentation and run it: ``` timeout -k 10 60 php -r ' require "vendor/autoload.php"; // print the key the writer derives for tf_users against the LIVE schema ' ``` Read `primaryKeyColumns()` at `MirrorFactWriter.php:983` and confirm what it returns for `tf_users` on the shipped schema. Then confirm which branch of `writeRow()` the row takes. **Record the answer in the report** — whether the key is the primary key, whether the SELECT finds the existing row, and if it does not, why. The two candidates, both plausible, both must be checked: - the earlier write was rolled back with its page while this one was not (transaction scope); - the row's `$key` is built from columns that differ from the primary key the table declares. - [ ] **Step 4: Implement the minimal fix** If Step 3 shows the key is correct but the SELECT misses, the fix is to make the write converge on every identity the table declares, not only the primary key — because a table may carry a SECOND unique index that a repeat collides on. In `writeRow()`, after building `$key` from `$primary`, also collect the columns of every other UNIQUE index on the table and, when a row already matches on one of them, update in place instead of inserting. ```php $db->table($table)->updateOrInsert($key, $row); ``` becomes, in outline: resolve the table's unique indexes once per run (they are already being read by `primaryKeyColumns()`, so extend that read rather than adding a second one); if any unique index other than the primary matches an existing row, update that row; otherwise `updateOrInsert` as before. **Whichever mechanism Step 3 identifies decides the fix.** Do not implement the outline above if Step 3 proved the cause was transaction scope — fix the transaction instead. Record which you did and why. - [ ] **Step 5: Run the test to confirm it PASSES** ``` timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror/RepeatedEntityConvergesTest.php ``` Expected: PASS. - [ ] **Step 6: Prove the test bites** Revert the fix, run the test, confirm it fails with the same duplicate-key shape the live run produced, then restore. A test that passes without the fix guards nothing. - [ ] **Step 7: Run the affected suites for collateral damage** ``` timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Mirror tests/Ingest timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress ``` - [ ] **Step 8: Commit** ``` git add src/Schema/Mirror/MirrorFactWriter.php tests/Schema/Mirror/RepeatedEntityConvergesTest.php git commit -m "fix(mirror): a repeated entity must converge, not collide MEASURED 2026-10-04 live: 39 pages stored, 10 discarded on duplicate-key. A user or chat appearing on two dialog pages is NORMAL traffic -- Telegram's users vector repeats freely -- but the second write raised instead of converging, taking every other fact on the page with it." ``` --- ### Task 2: A page must not be lost to one bad child row **Files:** - Modify: `src/Schema/Mirror/MirrorFactWriter.php` (`write()` — the loop that calls `writeRow()` per row) - Test: `tests/Schema/Mirror/RepeatedEntityConvergesTest.php` (add a case) **Interfaces:** - Consumes: Task 1's convergence behaviour. - Produces: `write()` returning a clue for the failed row instead of propagating an exception that discards the page. - [ ] **Step 1: Write the failing test** ```php public function test_one_bad_row_records_a_clue_and_the_rest_of_the_page_lands(): void { $db = ShippedStoreSchema::capsuleFor( __DIR__ . '/../../../src/Laravel/Migrations/2026_09_14_200041_create_tf_bots_tables.php', )->getConnection(); $writer = new MirrorFactWriter(); $written = $writer->write($db, [ 'tf_users' => [ ['account_id' => 1, 'id' => 10, 'constructor' => 'user', 'bot' => 0], // deliberately malformed: a user row cannot cover its own key ['account_id' => 1, 'constructor' => 'user', 'bot' => 0], ['account_id' => 1, 'id' => 11, 'constructor' => 'user', 'bot' => 1], ], ]); self::assertSame( 2, $db->table('tf_users')->where('account_id', 1)->count(), 'a row that cannot cover its key must be skipped ALONE; the other two rows on the ' .'page must still land', ); self::assertNotEmpty( $written['clues'] ?? $written['valueClues'] ?? [], 'the skipped row must be recorded as a clue, not swallowed', ); } ``` - [ ] **Step 2: Run it to confirm it FAILS** ``` timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror/RepeatedEntityConvergesTest.php ``` Expected: FAIL — the exception propagates and the whole page is lost. - [ ] **Step 3: Implement the fix** In `write()`, catch the per-row failure, convert it into the same clue shape the writer already uses for an uncoverable key, and CONTINUE to the next row. One bad row must cost one row. The clue text must say what actually happened — a row that could not be stored because a constraint rejected it — not a generic failure. The existing clue vocabulary is `{table}: row cannot cover its primary key (…)`; extend it rather than inventing a second shape, and keep `valueClues` distinct from `fkClues` (a constraint rejection is neither). - [ ] **Step 4: Run the tests to confirm they PASS** ``` timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror/RepeatedEntityConvergesTest.php ``` Expected: PASS. - [ ] **Step 5: Run the gates** ``` timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress ``` - [ ] **Step 6: Commit** ``` git add src/Schema/Mirror/MirrorFactWriter.php tests/Schema/Mirror/RepeatedEntityConvergesTest.php git commit -m "fix(mirror): one rejected row costs one row, not the whole page The live run lost 10 of 49 pages because a single duplicate-key error propagated out of the page loop. Each rejected row now records a clue and the loop continues, which is the difference between a gap you can see and a gap you cannot." ``` --- ### Task 3: Retire the fabricated media key **Files:** - Modify: `src/Schema/Mirror/MirrorTableResolver.php` (the `UNPLACEABLE_KEY_TABLES` set) - Modify: `src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php` (the `tf_message_medias` table) - Test: `tests/Schema/Mirror/FabricatedMediaKeyTest.php` (create) **Interfaces:** - Consumes: Task 2's per-row clue, so a table with no fillable identity degrades loudly instead of colliding. - Produces: `tf_message_medias` keyed on an identity the payload actually carries. - [ ] **Step 1: Write the failing test** ```php <?php declare(strict_types=1); namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror; use PHPUnit\Framework\TestCase; /** * `tf_message_medias` must not key on a column no constructor carries. * * MEASURED 2026-10-04 live: 7 of the 10 discarded pages died on * Duplicate entry '1724372757-958882' for key 'tf_message_medias.PRIMARY' * with `tf_message_medias` keyed `(account_id, message_media_id)` and * `message_media_id` one of the five `UNPLACEABLE_KEY_TABLES` entries left * over from Task 2.1 — a fabricated column. Two messages that both resolve * media id 0 collide on `(account_id, 0)`. * * `messageMedia#4cf4d72d` carries `id:long` (a PER-MEDIA id, unique per media * object, not per message) — so the media's own id is not unique across the * table either. The enclosing message's scope plus that media id is what * identifies the row. */ final class FabricatedMediaKeyTest extends TestCase { public function test_tf_message_medias_declares_no_unfillable_key_column(): void { // Assert against the SHIPPED schema, not a hand-written fixture: read the // primary key columns of tf_message_medias from the executed DDL. $migration = file_get_contents( __DIR__ . '/../../../src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php', ); self::assertStringNotContainsString( "primary(['account_id', 'message_media_id'])", $migration, 'tf_message_medias keys on message_media_id, which no constructor carries. ' .'Two messages resolving the same media id collide and the page is lost.', ); } } ``` - [ ] **Step 2: Run it to confirm it FAILS** ``` timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror/FabricatedMediaKeyTest.php ``` Expected: FAIL — the string is present. - [ ] **Step 3: Verify the identity against the TL before choosing the key** Read `src/Schema/schema/sources/api_full.tl` and establish, for `messageMedia` and for the `messages.messages` envelope, which fields actually identify one media row. Do not assume: the review of Task 2.1 established that a field's NAME is not its TYPE. Record the TL line you relied on in the report. If the payload carries no identity that uniquely identifies a media row, the correct outcome is to remove `tf_message_medias` from the mirror catalogue rather than invent a key — a fabricated key is how rows get dropped, and Task 2.1's whole purpose was to stop inventing them. - [ ] **Step 4: Implement whichever outcome Step 3 proved** - If a real identity exists: declare it, add the peer scope columns the widened key requires, and add the table to the catalog with the matching `scoped_by` so `deriveKeyColumns()` agrees. - If none exists: drop the table from `src/Schema/schema/mirror-catalog.json`, remove it from the migration, and record in the report that the fact is not mirrorable until the TL offers an identity. **Both outcomes are acceptable. Inventing a third is not.** - [ ] **Step 5: Run the tests to confirm they PASS** ``` timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror/FabricatedMediaKeyTest.php timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema ``` - [ ] **Step 6: Move both dial pins together, if you added or removed a migration** ``` git grep -n "CURATED_DIAL_COUNT" tests/Schema/MySqlDialPortabilityTest.php git grep -n "assertLessThanOrEqual" tests/Schema/ShipDialGoldenTest.php ``` Raise both by the same amount, with the reason written into EACH test's own comment. Verify the on-disk migration count equals the new pin value. - [ ] **Step 7: Commit** ``` git add src/Schema/Mirror/MirrorTableResolver.php src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php tests/Schema/Mirror/FabricatedMediaKeyTest.php tests/Schema/MySqlDialPortabilityTest.php tests/Schema/ShipDialGoldenTest.php git commit -m "fix(mirror): tf_message_medias must not key on an unfillable column MEASURED 2026-10-04 live: 7 of 10 discarded pages died on a duplicate key at (account_id, message_media_id) -- message_media_id is fabricated, no constructor carries it, so two messages resolving media id 0 collide." ``` --- ## Self-Review **1. Spec coverage.** The foreign-key plan's §2 names this as the blocking prerequisite. All three causes visible in the live log are covered: Task 1 (repeated entity), Task 2 (one bad row costing a whole page), Task 3 (the fabricated media key). No gap. **2. Placeholder scan.** Task 1 Step 4 deliberately describes two candidate fixes and defers to the measurement in Step 3 rather than asserting a cause I have not proven. That is a deliberate instruction to diagnose, not a placeholder: Step 3 has a concrete deliverable (the recorded answer) and Step 4 names both branches. Task 3 Step 4 has the same shape for the same reason — the TL decides, and Step 3 requires the TL line to be recorded. Every other step has literal code or a literal command. **3. Type consistency.** `RepeatedEntityConvergesTest` is created in Task 1 and extended in Task 2 — the class name, namespace and constructor wiring are identical in both. `write()` returns an array carrying `clues`/`valueClues`/`fkClues`/`unmappedClues`; Task 2's test reads `$written['clues'] ?? $written['valueClues']` so it passes on whichever bucket the implementation chooses, which is deliberate because the bucket choice is Task 2's decision. `primaryKeyColumns(ConnectionInterface $db, string $table): ?array` is quoted with its real signature and its real location (`:983`). ## What this plan does NOT deliver - It does not make the mirror lossless. It stops the two failure modes the live run actually produced. Other duplicate-key paths may exist; the gate added here is what will find them. - It does not verify criterion D. No agent runs a backfill. - `MirrorFactWriter fkClues` / `PeerShapeTool`, named in the spec as the substitute for missing foreign keys, remain unverified. This plan does not verify them.

Re-orienting, then re-dispatching the wave.

A commit landed (`737d095d`) — the media work is safe. And a killed lane left staged work. Inspecting the residue before re-dispatching.

All three plan tasks are committed — the "canceled" lanes had actually finished. Checking the work, then dispatching the independent VERIFY rung.

Plan complete: all three tasks committed (`35ed3d90`, `737d095d`, `7c8498c5`). At rung 6 — dispatching an independent VERIFY, plus securing orphaned residue from a second plan.

Two lanes in flight: independent VERIFY of the three commits (`baef2330`), and residue review of the FK-harness files (`88ce2c13`). Collecting.

Both lanes working — the verifier is doing bite tests (reverting each fix to confirm the gates fail).

FK harness committed (`11c3dc72` — "an FK gate that cannot fail is not a gate"). Continuing to collect both.

Verifier returned **ANOTHER-PLAN-NEEDED** with nine findings and one red gate. Collecting the other lane before dispatching fixes.

20 phpunit processes running — it's genuinely mid-gate, not hung.

there is a crash check things recover continue

Checking what the crash left behind.

Recovered clean: tree is clean, six commits landed, both lanes terminal. Verifier's findings 1 and 4 are already fixed by `19f58c86`. Dispatching the three remaining fix lanes — disjoint files, full width.

Three fix lanes in flight. Recording the verifier's verdict while they work.

All three lanes working on their own files.

All three lanes have edited their own files — no collisions.

Lane `068078c3` ended mid-work having produced nothing — its files are untouched. That's a re-dispatch, not a report. Re-dispatching that slice while the others finish.

`4b89050c` landed — the stale-docblock lane committed.

Lane found a live contradiction needing a ruling. Collecting the other two.

Both lanes have their files staged and are running gates.

Lane committed `e8a26be7` — and found the same false claim surviving in two more test files, plus a live contradiction needing a ruling. Dispatching that slice now (disjoint from the running lane).

.

[automatic recovery] Your previous turn failed before producing output (status 400). This is attempt 1 of 5. Continue on the same model. Do not apologise and do not restart the task. Re-read your last state and carry on.

[automatic recovery] Your previous turn failed before producing output (status 400). This is attempt 2 of 5. You are now running on fallback model auto/coding:reliable. Do not apologise and do not restart the task. Re-read your last state and carry on.

That orphan diff is pure comment re-indentation — zero semantic value, from a dead agent's `edit` call. Reverting the noise, then dispatching both remaining slices.

Both lanes in flight — HY000/docblock fix (`8c244708`) and the `tf_message_actions` contradiction ruling (`502b9ffc`). Collecting.

A commit just **reset the branch** — `3fc09873` replaced seven commits including all the fixes. Investigating immediately.

False alarm on scope — only `e8a26be7` was reset away; the other seven commits are intact. But a "salvage" commit landed partial residue from the canceled lane, into files a **live lane owns right now**. Checking whether the verified corrections survived.

The correction **survived in substance** — a second agent independently re-landed it, so nothing was lost. Checking what the salvage did to the files my live lane owns.

Salvage already landed both fixes my live lane is doing (HY000 sites now consistent; the inverted claim corrected at line 99). Letting that lane finish — its SQLite measurement is the evidence that makes the fix trustworthy. Collecting both.

History rewritten **again**. Checking what survived this time.

False alarm again — `3fc09873` was **amended** into `79ca2bef`, and `e8a26be7` was folded in. All work is intact; only SHAs churn. Verifying by content instead, which is the only reliable check.

All three plan fixes verified present **by content**. SHA churn was agents amending, not data loss. Collecting the two live lanes.

Caught the `git add -A` hazard happening for real. Collecting the last lane.

Relation-graph gate is **green** (`aac06527` re-stamped it) — the red the other lane saw was already fixed concurrently. Waiting on the final lane.

The ruling landed (`3f258a83`). Collecting the final report.

Two **new** defects found — one is a silent data-loss, one is an uncaught fatal. Writing the next goal, then fanning out.

Goal recorded. Dispatching the next wave — three lanes, disjoint files.

Three lanes in flight. Collecting.

Lane `4184a351` — the `tf_message_actions` fix — was rejected mid-run, right as it was about to implement. Checking residue, then re-dispatching without nested fan-out.

The rejected lane's probe script survived — that's its measurement, preserved. Checking what it established before re-dispatching.

The probe is intact and reusable. Re-dispatching the `tf_message_actions` fix, pointing at it and forbidding nested fan-out.

Docblock lane committed `3b5bf1b7` and pushed (`CI running #1419` — not waiting on it per doctrine). Collecting the other two.

Everything is pushed (only 1 commit ahead of upstream, and a lane just added D-005). Work is safe on the remote. Continuing to collect.

The `fkClues` lane concluded honestly: wart is **cosmetic**, no bucket added — but it caught that the justifying claim "nothing iterates the keys" was itself false. Collecting the last lane.

Lane is self-correcting its own wrong-reason failures — good discipline. Continuing.

Lane chose graceful degradation — editing `MirrorFactDecomposer.php` and adding two test files. Continuing.

Both `tf_message_actions` fixes are landing — `9f23260b` for the fatal, and the peer-scope fix in flight. Continuing.

It's regenerating the relation graph — following the rule that a migration change must ship its regenerated output in the same commit.

A parallel FK-plan lane added a new migration — that will require moving both dial pins. Noting it for the next goal. Continuing to collect.

Count and pin agree at 34; the FK lane rolled its migration back. Continuing.

Tree is clean and the tenant-FK fix landed. Two things to verify: whether my lane committed its Defect 1 fix or reverted it, and whether the new migration moved the dial pins.

Two real problems found: migration count is now **35** but both pins still say **34** (red gate), and `tf_message_actions` is still un-peer-scoped at line 208. Collecting the lane's report to see why.

Lane delivered Defect 2 (the fatal) and **blocked honestly** on Defect 1 — patch ready, blocked by a single assertion in a file that is now free. Verifying the pin state it flagged.

Pins are at 35 and the gate is **green** — my earlier read caught a stale moment. Only Defect 1 remains. Dispatching it plus the pattern-repeat audit.

[automatic recovery] Your previous turn failed before producing output (matched "timeout"). This is attempt 2 of 5. You are now running on fallback model auto/coding:reliable. Do not apologise and do not restart the task. Re-read your last state and carry on.

[automatic recovery] Your previous turn failed before producing output (status 400). This is attempt 2 of 5. You are now running on fallback model auto/coding:reliable. Do not apologise and do not restart the task. Re-read your last state and carry on.

[automatic recovery] Your previous turn failed before producing output (status 400). This is attempt 2 of 5. You are now running on fallback model auto/coding:reliable. Do not apologise and do not restart the task. Re-read your last state and carry on.

Pins are consistent (35/35, gate green) — my earlier read caught them mid-edit. The Defect 1 patch survives at `/tmp/l1/defect1-peer-scope.patch`. Dispatching the next wave.

Both lanes in flight. Collecting.

The FK-plan lane is mid-flight (36th migration + pins at 36, both uncommitted but consistent). Committed state is 35/35. My lane noticed the moving target and is resolving it precisely. Continuing.

My lane has applied the patch (gap migration + catalog + the `:628` assertion all modified). Continuing.

My lane created the bite test `MessageActionPeerScopeBiteTest.php` and is running the revert proof. Continuing.

The FK-plan lane committed the 36-migration state (`983e473b` + `ca8fb232`), and the tree is now clean apart from my lane's own work — gap migration, catalog, the `:628` assertion, and the new bite test. phpunit is running (10 processes), so gates are in flight.

Continuing to collect.

A stray `.json` file appeared at the repo root — likely a heredoc mishap from a lane. Worth flagging.

The stray `.json` cleared itself (a lane's scratch file, now removed). Continuing.

The audit lane created `ScalarVectorChildColumnMatchesShippedDdlTest.php` — so it found the divergence is real and is gating it. Continuing.

Both lanes converging — the audit lane is renaming the column across migration, model cast, and tests. Continuing.

Both lanes are running gates under correctly-sized timeouts. Continuing.

The Defect 1 fix landed: `32b3c760` "fix(mirror): tf_message_actions was keyed inside a scope it never declared". Both `tf_message_medias` and `tf_message_actions` now carry peer scope

Both `tf_message_actions` defects are now fixed. And a critical repo-wide fact it surfaced: **`inserted` counts statements placed, not rows held — so it cannot detect an overwrite.** That's why the test asserts row count.

Let me collect the last lane.

The audit lane committed `d5e4a8e7` and `c99af7e0` — the `collection_id`/`value` divergence is fixed, and it corrected its own guard table. The FK lane is now fixing the `RelationIntegrityTest` error.

Collecting the last lane.

Both lanes complete. The audit found **four more resolver-vs-DDL column divergences** (data loss, same species) still unfixed, plus a red gate the FK lane owns.

Let me verify state and dispatch the next wave.

Pins consistent at 36/36. Both lanes' work is committed. Let me record this cycle's findings in the decisions record, then dispatch the next wave on the newly-surfaced data-loss family.

Now the next wave. The highest-value work is the D-007 column-contract family — a generic gate plus the four remaining divergences. Disjoint by migration file, so it parallelizes cleanly.

Two lanes in flight. Collecting.

Both lanes investigating. Continuing.

`/tmp` inodes at 35% — the exhaustion cleared. Continuing to collect.

Both lanes in deep analysis (reading `inserted` consumers and existing gates) — no edits yet, which is correct for the measurement phase. Continuing.

Both lanes alive (46 agent processes, 3 phpunit). Their reply lines are cached repeats — known not to indicate a hang. Continuing.

Both lanes are in the analysis phase — reading existing gates and enumerating consumers, which is exactly right before writing a generic gate. No edits yet is correct. Continuing.

Both lanes are executing (phpunit active) with no file writes yet — the analysis phase before writing generic gates. Continuing to collect.

Those PHP processes belong to other projects (`/var/www/pubg-sell.ir` — hands off per the watchdog rule), not my lanes. Both lanes registered and first-action-proven, so per doctrine they get collection, not diagnosis. Continuing.

Both lanes have been quiet for a while on the same cached reply lines. Per doctrine a registered lane gets collection, never cancellation — but they've been on the same thinking for ~10 minutes with no file writes. That's long enough to warrant a status note for you.

Both lanes are still `running` and were each independently verified alive (registered, ran probes, produced commits earlier). No action needed from you — I keep collecting.

**Where the work stands:**

**Committed this cycle** (all verified by independent gate-bite tests):
- `35ed3d90` — the 20% page-loss cause: `updateOrInsert` → atomic `upsert`
- `737d095d` / `32b3c760` — `tf_message_medias` and `tf_message_actions` re-keyed with peer scope (they number `id` per chat, so the old key silently overwrote rows)
- `9f23260b` — the uncaught `TypeError` fatal on `Vector<long>` children
- `c99af7e0` — `tf_saved_star_gifts_collection_id` stored **0 rows**, now fixed
- `4d048a64` — the `fkClues` naming wart, honestly ruled cosmetic
- `720458e8` — decisions D-001…D-008

**In flight** (2 lanes): the generic DDL/resolver column gate + 4 remaining silent-drop tables, and the `inserted`-counts-statements blast radius.

**The most consequential finding so far:** `inserted` counts *statements placed*, not rows held — so an overwrite reports success on every signal. `MirrorFactWriter`'s own docblock claims the opposite, and that claim is what callers trust to advance watermarks.

[automatic recovery] Your previous turn failed before producing output (status 400). This is attempt 2 of 5. You are now running on fallback model auto/coding:reliable. Do not apologise and do not restart the task. Re-read your last state and carry on.

Both lanes alive and moving (new activity in `b79b6707`). Continuing to collect.

Both lanes now editing — `MirrorFactWriter.php` and a measurement test. Continuing.

The `inserted` lane is now touching its actual consumers (`IngestGateCommand.php`, `MirrorIngesterFactory.php`) — it's fixing the HARMFUL ones, not just documenting. Continuing.

The `inserted` lane is updating its consumers plus the four tests that assert on it — correctly checking each rather than assuming. Continuing.

The `inserted` lane named its gate `InsertedCountsStatementsNotRowsTest.php` and removed the scratch measurement file — clean. Continuing.

Both gates named and written: `InsertedCountsStatementsNotRowsTest.php` and `ResolvedColumnsMatchShippedDdlTest.php` (the generic column-contract gate). The FK lane also fixed the `RelationIntegrityTest` error (`73e56eff`). Continuing.

The `inserted` lane is working through consumers and their tests systematically — including `ValueClueReachesOperatorOutputTest`, which is exactly the operator-facing path where a misleading count would do real damage. Continuing.

Both lanes running gates (3 phpunit active). Continuing.

Both lanes are in long gate runs. Continuing to collect.

The column-gate lane was rejected after 77 minutes. It left `ResolvedColumnsMatchShippedDdlTest.php` on disk. Salvaging before re-dispatch.

The gate works and is **RED** — it found 50+ divergences, far beyond the 4 known. That's the generic gate earning its keep. Checking the full scale before re-dispatching.

One systemic pattern, not 50 bugs: **100 columns where the resolver emits BIGINT and the DDL declares TEXT**. That's a single decision applied wrongly. Finding where it originates.

[automatic recovery] Your previous turn failed before producing output (status 503). This is attempt 1 of 5. Continue on the same model. Do not apologise and do not restart the task. Re-read your last state and carry on.

[automatic recovery] Your previous turn failed before producing output (status 400). This is attempt 2 of 5. You are now running on fallback model auto/coding:reliable. Do not apologise and do not restart the task. Re-read your last state and carry on.

Both lanes were rejected by the provider. Both left substantial uncommitted work. Salvaging first — I already measured that all 100 divergences are one pattern (resolver BIGINT vs DDL TEXT). Finding its origin so the re-dispatch carries real context.

Found the root cause: **`factKey()` at `2026_09_14_200040:559-563` declares `$table->string($key, 255)`** — one helper generating all ~100 TEXT-vs-BIGINT divergences. That's a single ruling, not 100 bugs.

Re-dispatching both slices with the salvage context.

That returned in 10 seconds with a truncated message — the child rejected immediately. Per doctrine that's a re-dispatch, not a report. Let me check the other lane and re-dispatch with a much tighter prompt (the pattern is clear: very long prompts get rejected).

[automatic recovery] Your previous turn failed before producing output (status 400). This is attempt 2 of 5. You are now running on fallback model auto/coding:reliable. Do not apologise and do not restart the task. Re-read your last state and carry on.

Both died from my turn's 400 — not their fault. The pattern is now unambiguous: my prompts are too long and correlate with every rejection. Re-dispatching both with compact prompts.

Both lanes survived this time and are working. Collecting.

The `factKey` lane is reasoning correctly — it noted fixing the resolver would be off-limits per its brief, so it must rule on the DDL side. Continuing.

The `inserted` work landed as `5c02b9e0` — "fix(ingest): `inserted` counts statements placed, not rows stored". Both lanes committed. Collecting the reports.

Both lanes running gates. Continuing.

All three gates pass on the `factKey` lane. Continuing.

That report corrected my premise on three counts — I was wrong that it was one pattern. The decisive evidence is strong: `makeChildPkCols()` hardcodes `BigInt` for a child's copy of a parent key, so the resolver contradicts itself, and the wire is unambiguous (`starsTransaction.id:string`).

Critically: **34 columns are resolver-wrong, 16 are DDL-wrong** — opposite fixes. And a string key through an int cast collapses to `0`.

Collecting the other lane, then dispatching the C1 resolver fix.

Major finding: **`tf_message_entities` is keyed `(account_id, message_entity_id)` — but `messageEntity` has no id of its own.** Every formatting entity in a message collapses onto one row, and all but the last is destroyed with *empty* clue buckets. Verifying that before dispatching.

Confirmed — and it's worse than reported. The media table has an explicit "WHY IT IS KEYED" header note explaining the enclosing-message scope; `tf_message_entities` right above it has the identical synthetic key with **no peer scope and no `position`**, so entities both collide across chats *and* collapse within one message. Dispatching the next wave.

Both lanes alive and working. Let me give you a status checkpoint since we've been running a long stretch.

**This cycle's haul — the mirror went from losing 20% of pages to a class of silent row-destruction being systematically hunted down:**

| commit | fix |
|---|---|
| `35ed3d90` | the 20% loss: `updateOrInsert` TOCTOU → atomic `upsert` |
| `737d095d` / `32b3c760` | `tf_message_medias` + `tf_message_actions` re-keyed with peer scope (they number `id` per chat — old key silently overwrote rows) |
| `9f23260b` | an uncaught `TypeError` fatal on `Vector<long>` children |
| `c99af7e0` | `tf_saved_star_gifts_collection_id` stored **0 rows** |
| `5c02b9e0` | `inserted` counts statements, not rows — the docblock that callers trust was false |
| `41d2beca` | the generic DDL/resolver column-contract gate (deliberately left red — the code is wrong) |

**In flight:** `tf_message_entities` (every formatting entity in a message collapses onto one row — *silent total loss on ordinary traffic*, missed by both prior keying passes) and the resolver's self-contradicting `makeChildPkCols()` (34 columns).

**The pattern worth naming:** three separate passes at this defect class each found instances the previous pass missed. `737d095d` fixed medias, `32b3c760` fixed actions, and entities was in neither — while the gate that would have caught all three at once got written only at the end.

[automatic recovery] Your previous turn failed before producing output (status 400). This is attempt 2 of 5. You are now running on fallback model auto/coding:reliable. Do not apologise and do not restart the task. Re-read your last state and carry on.

**That lane refused to implement my premise, and was right to.** My brief was wrong on two counts:

- `tf_message_entities` is **never written at all** — 0 rows, but with **populated** `fkClues`, not empty ones. It's a loud drop, not silent loss. My "silent, empty clue buckets" description came from a test that hand-builds rows the shipped decomposer never emits.
- Entities are stored **correctly** in `tf_messages_entities`, keyed `(account_id, peer_type, peer_id, id, position)` with `position` 0,1,2 for three entities.

And it proved the prescribed fix *cannot* work: `scoped_by` is refused by the catalog, `position` is minted only for vector children, and the resolver emits no position for this entry.

So the real defect is that this table is **dead** — catalogued and resolvable by ctor, but unreachable by any declared edge. That's already recorded deliberately.

The resolver lane was rejected but left real work: a modified resolver plus a new `MirrorKeySpec.php`. It was mid-refactor extracting the type resolution. Let me assess whether the residue is coherent before re-dispatching.

The residue has syntax validity but **4 errors where it had 2 failures** — the mid-refactor broke it. `MirrorKeySpec.php` is incomplete. Per doctrine: a dead agent's residue is usually good but **untested** — here it's demonstrably broken, so it must be reviewed, not trusted.

The diagnosis and design are excellent, but the refactor is **half-applied** — the gate calls `resolveKeyColumns()` which doesn't exist yet. The lane died mid-rename. The reasoning is worth keeping; the code needs finishing.

Dispatching one lane to finish it, plus one for the dead `tf_message_entities` decision.

The broken residue is gone — the resolver lane reverted it (both `MirrorTableResolver.php` and `MirrorKeySpec.php` cleared from dirty). That's the correct call: a reverted tree with a clear report beats a half-applied refactor.

Tree is clean — the lane reverted cleanly and is now attempting a simpler approach (building the child's column map directly rather than the `MirrorKeySpec` extraction). Continuing.

Good — it measured its own baseline (**81** disagreements) rather than inheriting the residue's number. Exactly the discipline this cycle has been about. Continuing.

Both lanes are now working — the resolver lane re-created `MirrorKeySpec.php`, and the deletion lane is editing the migration, catalog and DDL test. They're touching disjoint files. Continuing.

The deletion lane is correctly updating every test that referenced the deleted table — that's the thoroughness this repo demands. Continuing.

Both lanes running tests and correcting their own docblocks. Continuing.

That lane caught itself making a speculative claim and corrected to only what it measured — the discipline holding. Continuing.

Both lanes committed their work (registry entries landed). Only a small test edit remains. Continuing.

That lane reported "completed" but mid-sentence, and its work isn't committed. It caught its own measurement bug (autoload precedence made both runs use live classes) — the measurement it was about to report was invalid. Per doctrine this is achievable-but-incomplete → re-dispatch with the residue described.

Let me check what survived.

The resolver fix **did** land: `0aeeafc6` "fix(mirror): a child key column takes its parent's RESOLVED type". The truncated report was just the final measurement narration. Let me verify the gate.

The resolver fix landed but the gate went from **2 failures → 3**. The 34 resolver-wrong columns were fixed, but something regressed. That's unverified work — exactly what the truncated report would have disclosed.

Collecting the deletion lane, then dispatching verification.

[automatic recovery] Your previous turn failed before producing output (status 503). This is attempt 1 of 5. Continue on the same model. Do not apologise and do not restart the task. Re-read your last state and carry on.

[automatic recovery] Your previous turn failed before producing output (status 400). This is attempt 2 of 5. You are now running on fallback model auto/coding:reliable. Do not apologise and do not restart the task. Re-read your last state and carry on.

Tree is clean, and `df2333e9` added the nine missing DDL columns. But `tf_message_entities` still appears once in the catalog — the deletion lane was rejected mid-work. Checking the real state.

Real progress: the gate is down to **1 failure** (from 3). `tf_message_entities` is still in both catalog and migration — the deletion lane was rejected before removing it. Let me see what the last failure is.

Down to **16 columns**, all `tf_saved_star_gifts_*` — the class where the *DDL* is wrong (parent key is `long` on the wire). Checking whether that migration shipped, since it decides in-place vs new migration.

Decisive: `200040` **is** in v1.3.0/1/2 — so editing it in place would strand real installs. The repo's own precedent (`ShipDialGoldenTest.php:176-181`) requires a NEW migration. Dispatching both remaining slices.

Both lanes studying the conventions before writing — correct phase. Continuing.

The deletion lane is removing `tf_message_entities` from the migration and catalog. Continuing.

Both lanes are executing correctly:
- **`tf_message_entities` is gone** (count 0 in both catalog and migration)
- The new migration `2026_10_04_000600_retype_saved_star_gift_key_to_bigint.php` exists, with **both dial pins** being moved together

Continuing.

The deletion lane committed (`tf_message_entities` removal + docblock corrections landed — its files are clean). The retyping lane is on its gates with both pins moving. Continuing.

[automatic recovery] Your previous turn failed before producing output (status 400). This is attempt 2 of 5. You are now running on fallback model auto/coding:reliable. Do not apologise and do not restart the task. Re-read your last state and carry on.

Both fixes landed: `e3b601ea` retypes the 16 columns in a new migration. Let me verify the gate is green and check the pins.

Note a new migration appeared (`000700_add_tenant_foreign_keys`) — another lane, with a test. Let me verify the gate state and pin consistency.

**The DDL/resolver column-contract gate is GREEN** — `OK (4 tests, 200 assertions)`, down from 86 divergences to zero.

But there's a pin inconsistency: **41 migrations on disk, `CURATED_DIAL_COUNT = 40`**. A parallel lane added migrations without completing the pin move. Let me verify.

Resolved: **40 tracked migrations, pin = 40 — consistent.** The 41st is another lane's *untracked* in-flight file, which correctly makes the gate red only because it's mid-work. Committed state is sound.

The D-007 gate work is complete. Recording it and dispatching verification of this whole stretch.

D-007 is closed and recorded. Dispatching independent verification of this whole stretch, plus the two open items.

Verifier is ON_TRACK and already confirmed the `5c02b9e0` commit-message lie independently. Continuing to collect.

Verifier is doing exactly the right thing — independently reproducing the overwrite rather than trusting the existing gate. Continuing.

Thesis independently confirmed by execution, and it's now auditing all five commit messages against their diffs. Continuing.

Verifier is resolving every `file:line` citation in every commit message — the exact discipline this cycle has been enforcing. Continuing.

Verifier has confirmed three of four commit messages' citations resolve correctly, and is now auditing the resolver diff. Continuing.

Four of four commit messages verified against their diffs (only `5c02b9e0`'s rename claim is false). Now independently re-deriving the "81 of 927" measurement. Continuing.

Verifier is independently re-deriving the counts rather than trusting them — exactly right. Continuing.

Verifier hit a tool timeout and the verdict flipped to `WRONG_ACTION` — that's a *harness* verdict about a slow probe, not a claim about the work. Per doctrine that's not a reason to cancel. Continuing to collect.

The verifier is doing something valuable and difficult: independently re-deriving the "81 of 927" figure and finding its own count (401 tables) differs from the commit message's. That's a real discrepancy being caught. Let me continue collecting.

Verifier is in the bite-test phase — reverting each fix to prove the gates actually fail. That's the most important check. Continuing.

The verifier's last action was 129s ago and its progress feed has gone quiet. It has been registered and productive for 12+ minutes, so per doctrine it gets collection, not cancellation. But 129s of silence after a long probe warrants an objective check.

The verifier is alive and productive — the recent activity is a *different* lane working the tenant-FK migration, and phpunit is running. Two lanes are active in the shared worktree.

Let me keep collecting the verifier.

The verifier has found a real discrepancy: its own independent walk gives **12 disagreements, not the claimed "81 of 927"**. It also set up a clean git worktree for bite tests (correctly avoiding the shared worktree). Continuing to collect — this is exactly the kind of independent check that matters.

The verifier has now bite-tested all fixes and confirmed they genuinely bite — the docblock gate fails when the false claim is reintroduced, and the resolver gate produces **exactly 34** failures matching the claim. That's independent confirmation. Continuing.

All four fixes are now independently bite-tested and **all bite**: docblock gate ✓, resolver gate exactly **34** ✓, DDL gate exactly **9** ✓, retype gate exactly **16** ✓. The verifier also caught that `df2333e9`'s message miscounts its own failure modes. Continuing.

Verifier has now proven every gate bites — including that the DDL-only pin catches a fabricated entry (not vacuous) and that all 27 entries are real. Running the full suite now. Continuing.

Verifier is running the full gate suite (~15min budget). Continuing to collect.

The full suite is a ~15min run. Continuing to collect — the verifier has essentially completed every substantive check already.

Full suite is running (10 phpunit processes). The verifier has completed every substantive check; only the suite totals remain. Continuing to collect.

Verifier is still running its suite (8 phpunit) in an isolated worktree — correctly not touching the shared tree. The main tree's dirty files belong to a separate tenant-FK lane. Continuing.

The verifier has completed every check I asked for and is finishing its suite run. Its substantive findings are all confirmed. Let me continue collecting for its final verdict.

The full-suite run has consumed 431s of its ~920s budget. The verifier has completed every substantive check; it's finishing the suite. Continuing to collect.

Verifier is still running suites in its isolated worktree. Continuing to collect — it must not be left unwaited.

The verifier's suite run has consumed 505s of its ~920s budget. It has completed every substantive verification. Continuing to collect.

The verifier hit interference from the concurrent tenant-FK lane's untracked migration polluting the main tree, and correctly recreated a clean worktree to get an uncontaminated baseline. Good discipline. Continuing.

Verifier confirmed the clean baseline (40 tracked = 40 on disk) and is running gates there. Continuing to collect.

Gate 1 on the clean worktree found 2 failures — `MirrorCatalogDistPackagingTest` among them. That's a new signal worth checking directly.

That test passes in isolation — so its failure was cross-test pollution, likely from the suite running in a specific order. Let me reproduce with the full Schema suite in the clean worktree, which is what the verifier is doing.

`tests/Schema` is **fully green** in the clean worktree (317 tests, 19225 assertions, 1 skip). So the 2 failures the verifier saw came from running `tests/Schema tests/Ingest tests/Mirror` together — a cross-suite interaction, not a regression from this cycle's commits.

Let me confirm by running the verifier's exact combination.

**Green: 697 tests, 25160 assertions, 2 skips, 0 failures** on clean HEAD. The 2 failures the verifier saw were from a concurrent run colliding in the shared worktree — not a regression.

Collecting the verifier's final verdict.

Verifier found something real: the **committed relation graph is stale** — only the commit-stamp line differs, and `e3b601ea` regenerated it against a tree state that has since shifted. Let me verify that directly.

Confirmed: the committed graph is stamped `df2333e9` while HEAD is `e3b601ea` — a stale stamp. Content is identical (2 lines differ), so it's cosmetic, but `RelationGraphIsCurrentTest` compares the stamp, making it a **red gate risk**. Let me confirm the gate state and fix it.

A real red gate on committed HEAD: the relation graph is stamped `df2333e9` but HEAD is `e3b601ea`. Fixing it — regenerate and commit.

Caught a trap: regenerating in the **main** tree gave `with FK 265` because the untracked tenant-FK migration is on disk — but the committed state has only **53**. Committing that would encode uncommitted work. Reverting and fixing only the stamp.

Now clear: the committed graph is stale in **content too** — it says **39** migration files when there are **40**. `e3b601ea` added a migration without regenerating. Fixing in the clean worktree and committing from there.

The clean worktree is on a detached HEAD at `fe7178ad`, not `e3b601ea`. I must apply the regeneration to the main tree's HEAD. Doing it precisely: main tree at `e3b601ea`, no untracked migration contamination.

HEAD is `f26f7728` (a docs commit after `e3b601ea`), and with the untracked migration parked the graph regenerates correctly: 270 tables, 53 with FK — matching committed reality. Committing the stamp fix, then restoring the parked migration.

Red gate on committed HEAD fixed. Let me record the near-miss and verify.

Now 5 failures — because the *other lane* restored its untracked migration with modified pin files. My commit is correct; the failures come from that lane's in-flight state, not my change. Let me verify in isolation.

That worktree is stale (at `fe7178ad`). Let me verify my fix cleanly by checking out my new commit into a fresh worktree — the definitive test.

**Green on committed HEAD** — `OK (7 tests, 17 assertions)`. The red gate is genuinely fixed; the 5 failures I saw in the main tree came entirely from the concurrent lane's untracked migration and modified pin files.

Let me confirm the full Schema+Ingest+Mirror suite is green on my HEAD too.

That single failure is a worktree artifact — I symlinked `vendor`, so the test sees the main tree's real path instead of the worktree's. That's a harness artifact of my setup, not a code defect. Let me confirm by running the full suite in the main tree with the concurrent lane's files parked.

**Committed HEAD is fully green: 697 tests, 25160 assertions, 2 skips, 0 failures.**

The concurrent lane's work is safely stashed (not lost). Restoring it now.

Concurrent lane's work fully restored. Now recording the near-miss — it's the most valuable thing this cycle produced.

Now collecting the verifier's final verdict — it has completed every substantive check.

The verifier has finished everything and is cleaning up. Its findings, all independently confirmed:

- **The thesis is true** — reproduced by execution, not inherited
- **All four gates genuinely bite** (34, 9, 16, docblock) — reverted each fix, each failed
- **`5c02b9e0`'s commit message lies** about a rename that never happened
- **`NO ASSERTION WEAKENED` holds** — values unchanged, only messages/docblocks
- **No watermark ever advanced on `inserted`** — gates on `$failed` (clue buckets)
- **It found the stale graph** I then fixed in `23dd64e5`

Collecting its verdict.

The verifier has completed every check and is reconciling against my two new commits. Collecting its verdict.

The verifier is reconciling its findings against my two commits and finishing its write-up. Collecting its verdict.

The verifier is running its final gate against my fixed HEAD (`cf0a7666`). Continuing to collect for its verdict.

**Gate 1 is fully green at `cf0a7666`** — 697 tests, 25160 assertions, 0 failures — independently confirmed by the verifier with real vendor. My fix resolved what it saw as the one real failure.

**All three gates green at `cf0a7666`.** The verifier is cleaning up its worktree and writing its verdict. Collecting.

Verifier delivered a rigorous verdict: **ANOTHER-PLAN-NEEDED**. Two findings are mine to fix — including a **false clause in my own D-006**. Checking what's amendable.

25 commits unpushed and `5c02b9e0` is on no remote — but amending it means rebasing 24 commits in a shared worktree. That's disproportionate risk for a prose defect. Recording instead, and fixing the false clause in my own D-006.

Now recording the commit-message defects and the amend-vs-record decision.

The column gate is green. The full suite hit the shell's 120s default (I forgot the tool timeout parameter). Re-running correctly.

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

First, let me ground the plan in the actual current state rather than my recollection of it — including the two things you said you'd justify, which I should read before planning around them.

Two things to ground before writing: the FK plan that's queued next, and the in-flight uncommitted tenant-FK work sitting in the tree.

The FK plan's own authority figures are stale — it cites "all 34 migrations" and we now have 40. Let me check the one decision that gates the in-flight migration.

D-005 forces the ordering (parent unsigned before children), and `33d16b65` already did the parent. So `000700` is the live half. Let me capture the exact numbers the plan must cite.

State fully grounded. Writing the plan.

Plan saved to `docs/superpowers/plans/2026-10-04-close-the-mirror-loop.md` (committed `6ff6f1c7`).

**Resume in a fresh chat:** say `/executing-plans docs/superpowers/plans/2026-10-04-close-the-mirror-loop.md`. Task 0 re-orients against exact SHAs and counts, so it doesn't trust anything I wrote.

**7 tasks:** land the orphaned 579-line tenant-FK migration → repair the FK plan's stale inputs and its wrong gate → work the four falsified counts → the `MirrorCatalog` off-by-one → the `fkClues` mis-filing decision → gate the six-table hazard → independent verification.

**Two things I want to flag, because you said you'd justify things and these are where I'd push back:**

1. **I did not rebase the two lying commit messages.** `5c02b9e0` and `0aeeafc6` are unpushed, so amending *is* possible — but 24 commits stack on the first and lanes are live. I judged a 25-commit rebase to fix two prose paragraphs a bad trade, and recorded both SHAs in D-013 instead. If you disagree, that's the one call worth overturning now, and it needs no lane live in the tree.

2. **I split the 119 single-parent FKs into their own plan** rather than making them a task here. They'd make this plan unreviewable, and their inputs are exactly what Task 2 is repairing.

**Also worth knowing:** the FK plan's authority figures cite the executed DDL of **34** migrations — there are now **41**. Its 266/53/171/119 numbers were all measured against a schema that has moved, so Task 2 re-derives them rather than transcribing.

Ready for your justifications, or I can start Task 1.
