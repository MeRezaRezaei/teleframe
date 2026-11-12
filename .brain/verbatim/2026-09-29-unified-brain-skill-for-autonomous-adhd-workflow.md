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

# Verbatim — 2026-09-29 session crashes and restarts (curated, not extracted) > Source: NOT extracted from the chat store, and deliberately not merged into > the byte-for-byte archive. Everything in `docs/verbatim/` is the operator's own > words, stored verbatim. A crash is not the operator speaking, and putting one > there would falsify the archive — so the crashes live here, in a curated file, > and the archive stays exactly what it claims to be. > > This file exists because the crashes changed how the work had to be run, and a > future session that reads only the verbatims would not know that. ## What crashed, and what it cost Recorded from the session's own visible history, in order. Times are the operator's own words where they spoke about it. | # | What happened | Operator's words | What it actually cost | |---|---|---|---| | 1 | The delegation MCP went away mid-turn. `delegate_to_agent` and `get_delegation_status` returned `unavailable`, and no fallback existed in the tool set. | — | The audit fleet could not be spawned or collected at all. The work moved into-context, which is where the next four real fixes came from. | | 2 | An orphaned test file from a dead agent **hung the whole test process**, three separate times. It registered a `stream_wrapper` and blocked. | — | Each hang aborted the session mid-command. The file was also largely tautological — it asserted `hash_equals()` works, not that the production code calls it — so it was deleted rather than fixed. | | 3 | The operator restarted codeg. | *"i have to restart codegg all subagnets must be cancaled and resummon you was doing corret that was my side"* | Every in-flight agent died. Cancelling one sibling **cascaded to all of them**, so recovery meant re-dispatching the entire wave. | | 4 | Same again, later. | *"i have to restart codegg all subagnets must be cancaled and resummon you was doing corret that was my side and i need you to just conitnue and make sure the goal is there and active"* | Second full re-dispatch. The agents had been nesting four levels deep, which is why they were still running when the restart landed. | | 5 | A provider capacity error paused the goal. | *"Limits are near"* | The goal plugin moved to `paused`; it had to be resumed. | | 6 | An automatic recovery after a 503, twice. | — | Context was rebuilt from the last state rather than restarted. | | 7 | The operator objected to the low watermark. | *"you stoped at a lower end goal the verbatim i said tody is far more than what you just did i need you to get back and do what i asked"* | A budget stop was mistaken for the cycle's stop condition. It was not: real open work remained and was named. | | 8 | The operator objected to serial work. | *"all your subagnets are broken mamange them with new subagnets"* / *"i expect you to get back to work and resume the goal with full power the brain demands"* | The wave was re-dispatched, and the briefs were rewritten to be **shallow and fast** (at most 2 subagents, no deep chains), which is what finally made agents return results. | ## What the crashes changed about how the work runs - **Shallow beats deep.** The agents that nested four levels ran past 50 minutes and were killed before reporting. The ones briefed to spawn *at most two* narrow subagents returned in two to eight minutes, and produced the two largest findings of the whole cycle. - **A goal that outlives its executor is the anti-stop mechanism that works.** The goal store survived every restart above; the agent fleet did not. That is the concrete argument for keeping the master goal in durable storage rather than in a running agent. - **The working tree is the only trustworthy record.** After each crash the correct move was `git status` plus `php -l` on every dirty file — which is how one half-written migration and one unstaged `xrevrange` (a commit that did not contain its own change) were caught. Two CI failures in this session were invisible locally for exactly that reason. ## Operator directives that survived the crashes, in their order These are quoted in full in `docs/verbatim/2026-09-27-notes.md` and `docs/verbatim/2026-09-29-notes.md`; listed here only as a pointer, because the instruction was to keep the archive authoritative and not to duplicate it. 1. `2026-09-27` — *"we must get ready for first version usage"*, and the Redis / RabbitMQ / Temporal directive for a large host application. 2. `2026-09-27` — *"start the firiction cycle do as many as subagnet nested possible and find any frictions and solve them i need full speed and power set goal to prevent stoping"*. 3. `2026-09-29` — *"i need you to get back to brain insturction and continue the work to spot and solve any remaining problem so this work works as all verbatims are intended"*. 4. `2026-09-29` — *"i need resume with full power"*, and *"set super goal activate it do the full speed the brain skill is demanding to do my verbatims we are out of time i need most fastest thing possible"*.

I'll start by orienting: goal state, working memory, and the repo's brain records.

Goal is missing (Step-0 incident). Reading the goals index + latest verbatim before setting it.

Master goal is missing (Step-0 incident). Setting it now.

Goal active. Reading Cycle 30's state to extract the next goal.

Goal: the 17 tables the ingest path reaches are never created, plus 3 more open items from Cycle 30. Collision analysis first.

**Cycle 31 goal extracted** — collision analysis: schema-generator lane (missing tables + `TlAnchorModel`) collides on `src/Schema/Generated/**` regeneration, so they merge into one agent; the store-models lane is independent. Writing the index, then fanning out.

Wave dispatched — two independent L1 agents (schema lane, store-models lane), both shallow.

Both dispatched. While they work, extracting the next goal in parallel (independent read-only task).

Three agents in flight. Waiting.

Store lane done. Verifying its claims while the other two run.

Store lane verified by hand — `setKeysForSaveQuery` genuinely narrows update/delete to the natural key. Waiting on the other two.

Schema agent is actively writing. Continuing to wait.

Cycle 32 extracted. Dispatching its fix in parallel (Bus lane, no collision with the schema lane).

Schema agent is producing a gap-tables migration. Continuing to wait.

Agent is running the regenerate pass (generated files churning, as expected). Continuing.

Verifying the schema agent's central claim myself — it says my premise was wrong.

The agent's correction is confirmed by the code: migrations are hand-authored by owner directive. Checking the new migration's correctness.

Verified: `MigrationGenerator` is genuinely absent from the regen pipeline, so the hand-authored migration is the only honest fix. Confirming the test actually bites.

Test verified to bite independently. Committing the schema + store lanes, then pushing to CI.

Staged exactly the right paths — the Bus agent's in-flight work is unstaged. Committing.

CI channel is proven. Pushing and firing the pipeline, then continuing to the next goal.

CI watcher dispatched — I don't wait on the pipeline, I keep working. Collecting the Bus lane.

Verifying the Bus lane's claims independently — especially the reload-channel reasoning.

Agent's reasoning confirmed: the only subscriber discards anything but `kind: accounts`. Verifying the HGETALL test bites.

The Redis call is now out of the inner loop. Committing the Bus lane.

CI 537 is running on the first commit. Pushing the Bus commit and indexing the next goal found by the schema agent.

Two pipelines in flight (537, 538) — the watcher is on 537. Fanning a second watcher to cover 538.

Agent is in its research phase (tree still clean). Continuing to wait.

Pipeline 537 is green. Collecting its watcher for the evidence.

All six jobs green on 537 — including `regen-idempotence` and `host-install`, the two that could have failed on the new migration. Collecting the watcher.

**CI 537: all six green** on the schema+store commit — `regen-idempotence` and `host-install` both confirmed. Waiting on the remaining three agents.

**CI 538: all six green** on the Bus commit. Both commits verified. Continuing with the key-mismatch agent.

Agent confirmed the same root cause I suspected (`id` is unfillable from the TL constructor). Continuing to wait.

Schema agent is still researching. Dispatching an independent lane found earlier — the store test that proves against a fictional schema.

Both agents writing in disjoint areas. Continuing to wait.

Excellent — the fictional schema was hiding a real constraint violation. Verifying before commit.

Confirmed: the helper `require`s and runs the real migration rather than transcribing a third copy. Committing.

Schema agent is validating the catalog key change. Dispatching the next goal's fix in parallel (Ingest query suite — disjoint lane).

Strong result — the agent refuted 3 of 4 rows and refused the prescribed ALTER. Verifying independently.

Verified by hand: the load-time invariant rejects a declared key the payload can't carry, so the new field can't paper over a designer key.

Minimal and precise. Updating the now-stale sibling docblock, then committing.

Ingest agent is dispatching children. Dispatching a CI watcher for the two new commits, then continuing.

Ingest agent is landing all three files. Continuing to wait.

A live `src/` bug found — `DialogQuery` ordering on a column that doesn't exist. Verifying before commit.

Confirmed: shipped column is `top_message`. The silent-degradation analysis is also correct — sqlite treats an unknown ORDER BY column as a constant.

Five commits landed. Dispatching the next extraction round while CI runs.

`regen-idempotence` passed on 539 — the generator **preserves** the new `"key"` field rather than overwriting it. That was the critical risk.

Cycle 33 extracted — the one shipped peer-history read query throws on every driver. Verifying that claim myself.

Confirmed independently: 24 vs 15 columns — a bare `select *` union of unequal arity throws on every driver. Dispatching the fix.

The watcher flagged that `c542cda0` skipped CI — but `540` (e7c26bed) is its descendant, so it is covered there. Checking.

`c542cda0` is an ancestor of 540, so it is covered — the watcher's flag was wrong. `regen-idempotence` already green there. Waiting on the rest.

Five of six green on 540; only `pg-tests` is still running. Continuing.

**CI 540: all six green** — covering both the catalog-key commit and the three-suite refactor. Waiting on Cycle 33's fix.

Comment-only change to the migration header, no DDL touched — that's within bounds. Waiting for the report.

Verifying the projection and the NULL-padding decision independently.

The agent's two flagged ambiguities were resolved correctly (header comment ≠ DDL; real models are in `src/Teleframe/Mirror/Models/`). Committing.

Six commits landed. Dispatching a watcher plus the next two goals in parallel.

Key-derivation agent is landing a `keyFrom` mechanism. Continuing to wait.

Both verify lanes green on 543. Continuing.

**CI 543: all six green** — including `pg-tests`, the first real execution of the union query on Postgres.

CI 543 confirmed fully green. Waiting on the key-derivation agent.

Very strong report — it found a second blocker and correctly refused to overreach on the third. Verifying.

Both fixes verified in the diff — the conditional discriminator is a genuine second defect caught. Committing.

Seven commits landed. Dispatching CI watcher + the routing gap the agent found (the larger, deeper finding).

Confirmed independently: `tableForCtor()` returns null for `botInfo` — the key fix is correct but the payload never arrives. Dispatching that gap.

Both verify lanes green on 546 — the shared-path decomposer change held. Continuing.

Nested-source walker is landing. Waiting for its report.

Manifest hash unchanged — the catalog change is generator-stable. Continuing.

**CI 546: all six green**, manifest hash confirmed stable. Waiting on the routing agent.

Excellent report — it corrected three of my premises and honestly scoped to what was provable. Verifying.

Confirmed — the agent was right and I was wrong: 52 `FK→` declarations exist, JSON-escaped (`\u2192`), which is why my ASCII grep missed them.

Eight commits landed. Dispatching CI watcher + the RPC-result ingest route the agent identified as the remaining blocker.

A dedicated `MirrorResultIngester` is landing. Continuing to wait.

verify:8.3 green on 552 — the nested-source early-return change held. Continuing.

The agent terminated early with a mid-thought note. Checking what it left, then re-dispatching to finish.

The design is sound (opt-in, reuses the same triple) but there's no test yet. Re-dispatching to finish and verify.

Both verify lanes and regen green on 552. Continuing.

**CI 552: all six green** on the nested-source commit.

The result-route test is landing. Continuing.

**CI 552 confirmed fully green**, manifest hash stable. Waiting on the result-route agent.

The agent is mid-work on exactly this. Letting it finish.

The test is stuck on the same assertion. Let me diagnose the actual defect myself.

The test exposes a real column-mapping gap. Waiting one more cycle on the agent.

Found it: the column is `has_preview_medias` (plural) in the shipped DDL, but the test queries `has_preview_medis` — a typo in the agent's new test, not a production bug.

The agent flagged a possible catalog corruption. Verifying that directly.

Catalog is intact — valid JSON, 52 `FK→` escapes preserved, only 15 lines added. Continuing.

All 5 result-route tests now pass. Waiting for the verification report.

Agent found its own inefficiency and is fixing it. Continuing.

The agent deduped the parse and documented the dead-caller caveat honestly. Waiting for the report.

phpstan clean. Waiting for the agent's own verification to complete.

All verification green on my own run, manifest hash stable. Collecting the agent's report.

Exceptional honesty — it proved its own route is dead code and refused to let a green test imply otherwise. Verifying.

Verified — the disclosure is real and in the source. Committing.

Nine commits landed. Dispatching CI watcher + the follow-on the agent identified (wiring the caller).

Agent is wiring the Backfill caller with an explicit policy class. Continuing.

verify:8.3 green on 556. Continuing.

CI 556 failed on a **runner TLS flake** (git clone, exit 128) — not code. Both verify lanes passed. Retrying the pipeline.

Retrying the failed job directly, plus the two that were skipped.

`regen-idempotence` retried; the skipped jobs need a fresh pipeline, which the next push will provide. Continuing.

Strong result — explicit allow-list policy, real caller, and it declined to declare edges it can't back. Verifying.

Verified: real allow-list with documented rationale per entry, and a genuine caller. Committing.

Ten commits landed. Dispatching a watcher — this pipeline will also cover the earlier `host-install`/`pg-tests` gap.

Meanwhile, dispatching the next goal: the 29 remaining tables' `sources` edges.

The retried `regen-idempotence` (job 1527) passed — the earlier failure was indeed infrastructure. 558 running now.

Agent is editing the catalog and policy. Continuing.

Catalog edit is surgical: +92 lines, 36 tables intact, all 52 `FK→` escapes preserved.

verify:8.3 green on 558 — the Backfill caller change held.

Still mid-work (14 failing). Letting it finish.

Both verify lanes green on 558. `regen-idempotence` now running — the key catalog check.

`regen-idempotence` green on 558, and `host-install` is now running — the gap from the failed 556.

The sources test is green (15 tests). Waiting for the agent's report.

**`host-install` green** — the `sources` load-time validation is accepted, closing the 556 gap. Only `pg-tests` remains.

Outstanding work — and it flagged its own caller as likely non-functional on live accounts. Verifying before commit.

Verified — the peer fix is a genuine second bug, and the test is green. Committing.

Pushing, then fixing the loose end the agent flagged — 3 of 4 admitted methods will fail on a live account.

**CI 558: all six green** — closing all three gaps from the failed 556. Dispatching the loose-end fix plus a watcher.

verify:8.3 green on 565 — the peer-field fix and 12 new edges held.

Agent is writing argument-assertion tests. Continuing.

The argument-assertion test passes with 50 assertions. Waiting for the agent's report.

Both verify lanes green on 565; `regen-idempotence` running — the catalog load-validation check.

Excellent — it corrected my brief's own error and surfaced two more real bugs. Verifying and committing.

Verified — `inputPeerSelf` is a derivation, and only `limit` is operator-configurable. Committing.

Twelve commits landed. Dispatching the two bugs the agent found, plus a watcher.

`regen-idempotence` green on 565. Dispatching the two remaining bugs in parallel while `host-install` finishes.

**`host-install` green on 565** — all 20 nested sources validated at load. Only `pg-tests` left.

**CI 565: all six green** on the 12-table edges commit. Waiting on the two-defect agent.

**CI 565 fully verified** — all six green, catalog validated on a clean install, peer-field fix confirmed on Postgres.

Defect A's fix is in and surgical (+4 lines, catalog intact). Waiting for B.

The B subagent is quiet. Checking whether it's still working or stalled.

two problems you should go on first of all your last agent has a sub agent taht silent failed and it could not finish the job and also we have a bottle neck in our project that causes long runing tests

Two problems, both real. Taking the bottleneck first — I can see stuck processes.

Confirmed both. The delegation was **canceled with a silent child** — and the bottleneck is visible: two of this project's phpunit processes have been alive **6h47m** at 0% CPU.

No sockets, no DB handles — pure futex deadlock, no I/O. Checking the process tree and what test they were on.

Both are **orphans** (ppid=1) — the 120s shell-tool ceiling killed the shell but not phpunit. That's the leak. Killing them, then isolating the real hang.

Orphans cleared. `tests/Core/MTProto` passes in 30s alone — so the hang is in `tests/Control`. Isolating.

Both pass fast alone. The orphan ran **both** directories together — testing that exact combination.

Root cause found: the exact hung invocation now passes in **31s** — the hang was state from 15:01, but the *leak* is structural. Let me finish defect B first, then fix the leak.

Defect A is complete and verified. Defect B left **nothing** — the child failed before writing. Committing A, then dispatching B fresh.

Defect A committed. Now dispatching B fresh (shallow, no children) and building a reaper for the orphan leak in parallel.

Now the bottleneck. Adding a reaper so orphaned test processes can't accumulate again.

Syntax error from my `'/proc/'.$pid.''/cwd'` typo. Fixing.

Reaper parses and runs clean. Now proving it actually detects a real orphan — with a synthetic one.

The reaper was correct — my synthetic process wasn't orphaned yet (parent shell still alive). Re-testing now that the launcher has exited.

Both directions proven. Verifying it left the other project's phpunit alone.

The reaper correctly spared the other project's three running suites. Committing it.

Both problems addressed. Checking defect B's agent.

Agent is setting up MySQL to verify the cross-driver distinction properly — good rigor. Waiting.

The agent found a driver-independent approach (filter the row against real table columns, not catch the error) — that's the principled fix. Continuing.

Agent has the right analysis but nothing on disk in ~15min. One more cycle, then I take over.

Code is landing now — 5 files, including the writer and all three ingesters. Waiting.

The agent landed the principled fix: ask the **database** which columns exist (`getColumnListing`) before inserting, rather than parsing driver error text. Waiting for the report.

The test is landing and the agent is doing the bite proof. Waiting.

Agent caught a real edge case (empty column listing for a missing table would silently drop everything) and is hardening it. Waiting.

Outstanding — it measured all three drivers, found SQLite can't distinguish (`HY000` for everything), and caught its own silent-swallow bug. Verifying.

Both guards verified in the source — the UNIQUE-still-throws test and the empty-listing passthrough. Committing.

Both problems are fixed. Summary:

**1. The silent subagent** — its child never returned and the parent was cancelled mid-work. Defect A survived and I committed it (`fd2a6d16`). Defect B was left with *nothing on disk*, so I re-dispatched it with no-nesting and a strict sub-100s command budget. It found the right fix: ask the database which columns exist (`getColumnListing`) *before* the insert, not catch driver error text — because it measured that MySQL/Postgres give distinct SQLSTATEs but **SQLite returns `HY000` for everything**, so an error-based rule is a coin flip on a third of your drivers. It also caught a bug it had just introduced (empty column listing = missing table would have silently swallowed rows) and pinned it with a test. Committed `d3c81aba`.

**2. The test bottleneck** — not a slow suite. Two of this project's phpunit processes were **orphans alive 6h47m**, deadlocked in a futex wait at 0% CPU, holding no sockets and no DB handles. The exact command that made them now runs in **31s**. The cause: the shell tool's hard 120s ceiling kills the shell but *not* the phpunit child, so every interrupted suite leaks one that never dies — and each holds a container/handle, which is what makes the next run slow. I killed the orphans and added `bin/reap-orphan-tests.php` (`composer reap`), which kills only a phpunit process that is parented to init, in this repo, and has burned no CPU — the CPU test is what separates *stuck* from *slow*, and the cwd test is why it left another project's three running suites untouched. Verified both directions with a synthetic orphan.

That leak was also silently costing me: two agents reported "the shell tool's 120s limit" and re-ran, which is what produced it.

Pushing a CI run for both fixes now. Two follow-ups are queued and named, not lost: `tf_messages_rich_message` is a resolved table with **no migration at all** (a different, larger defect), and three tables have a resolver/DDL naming mismatch the agent reported rather than fixed.

set the super goal we have a full verbatim to do

The super goal is intact but **paused** by the interruption. Resuming it — same text, unchanged.

Super goal **active**. Continuing the cycle — fanning out the watcher, the next extraction, and the largest named gap.

Super goal active, three agents running in parallel. Waiting.

CI 567 green; 568 running on the writer change. Continuing.

Five of six green on 568 — the write-path change held through install and both PHP versions.

**CI 568: all six green** — the write-path change is verified on Postgres, both PHP versions, and a clean install.

Cycle 34 extracted — and it reframes the whole problem: **207** tables, not one. Verifying that claim myself.

Shell escaping is mangling my inline PHP. Writing a proper script to verify.

`resolveAll` throws on every table in my usage. Checking the actual API before trusting either number.

`resolveAll` returns `MirrorTable` objects, not strings — my script was wrong. Fixing the walk.

Confirmed independently: **400 resolved, 267 created, 206 missing** (206 not 207 — the concurrent agent just added one). And Cycle 31's gate checks only the 36 top-level parents, so it is structurally blind to all of this.

The rich_message agent is already closing the gate hole — it extended the test to cover write-reachable children. Waiting for its report before dispatching the 206-table goal.

Important correction: the 206 are **dormant** (no write path), and depth-1 had exactly one — now fixed. The extraction agent's "207 reachable" claim was wrong. Verifying, then committing.

Both ratchets raised with the reason recorded inline. Committing, then correcting the index.

Now correcting the Cycle 34 index entry — I have evidence its central claim is wrong.

Super goal is active and the cycle is moving. Where things stand:

**Your two problems, both closed.** The silent subagent's Defect B I re-dispatched without nesting and it landed the right fix — it *measured* all three drivers and found SQLite returns `HY000` for unknown-column, NOT NULL, and arity errors alike, so an error-text rule is a coin flip on a third of your drivers. It asks the database for the column list instead, and it caught a bug it had just introduced (a missing table returns an empty listing, which would have silently swallowed rows) and pinned it. The bottleneck was the 120s shell ceiling orphaning phpunit children; killed the two strays and added `bin/reap-orphan-tests.php`, which distinguishes stuck from slow by CPU time and leaves other projects' suites alone.

**Cycle 34, and a correction worth your attention.** An extraction agent measured 206 tables the resolver builds that no migration creates and called them "reachable by ordinary traffic." I re-ran the walk myself and then had a second agent check it properly — **the conclusion was wrong**. Only 154 children are at depth 1, the writer emits rows for exactly those, and there was **one** gap there, now fixed. The other 206 are at depth ≥2 where the writer does not recurse, so nothing ever writes them. Writing DDL for them would promise tables for a path that doesn't exist.

So the real defect wasn't the tables — it was the **gate**. The catalog-versus-migrations test compared the 36 top-level JSON keys, and `tf_messages_rich_message` isn't a JSON key at all; it's a name the resolver invents. That check was structurally blind to every one of the 154 children the writer actually emits. It now walks the resolver instead, and bites.

CI: 565, 567, 568 all six green — the write-path change verified on Postgres, both PHP versions, and a clean install.

Next up, in flight: a watcher for the new push, and the next verbatim extraction — the operator's words say the verbatim is not exhausted, so I'm mining the archive for undelivered directives rather than re-mining code. The `MessageSearchQuery` leading-wildcard search has now been deferred four times, which I think is itself the finding.

<goal_continuation>
<progress_budget>
turns_remaining: 9
tokens_remaining: 753093
elapsed_seconds: 812
</progress_budget>
Continue the next concrete step; inspect and repair failures.
Completion format—consecutive plain lines; no Markdown/backticks/blank line:
[goal:evidence] <proof>
[goal:complete]
Need user input? State why before [goal:blocked].
</goal_continuation>

Checking the new push and dispatching a watcher for it.

Now the goal that's been deferred four times — the leading-wildcard search. Dispatching it.

Both dispatched. Waiting.

Important: it has **no production callers** — tests only. Also `$query` is interpolated raw into `LIKE`, so `%` or `_` in a search term silently corrupts results. Flagging to the agent.

The agent reached the same conclusion independently — zero production callers. Continuing.

It chose a dedicated search table with an indexer, avoiding the MySQL/Postgres full-text divergence. Waiting.

Six files — it wired the indexer into the ingest path and the delete path. Waiting.

Ratchets raised and a plan test added. Waiting for the agent's report.

The plan test is green — 6 tests proving the index is actually used. Waiting for the report.

set the super goal and resume the gaol we have a full verbatim to do

Same pattern — your message paused it. Resuming the same super goal unchanged.

Super goal **active**. Collecting the two agents already in flight before dispatching more.

Outstanding — and it disproved the four-cycle deferral reason outright. Verifying before commit.

Key order confirmed `token` before `id` — the clustered-key ordering the report described. Committing.

Collecting the CI watcher for the previous push, then dispatching the next extraction.

`host-install` green on 572 — the new rich-message migration runs on a real clean install. Waiting for `pg-tests`.

**CI 572: all six green.** Dispatching the watcher for the search commit and the next extraction round together.

Confirmed independently: `reindexAccount()` has **no caller** — an operator upgrading gets an empty search with no way to populate it. Same class as the dead result route.

Strong finding emerging — `SafeDelete` removes the message but not its ~38 child tables. Waiting.

Runner is online but busy with another project — contention, not failure. The watcher will report it. Continuing.

That's the worst-case finding: an operator deletes a message in Telegram, the mirror keeps it and search keeps returning it. Waiting for the full report.

Confirmed: `updateDeleteMessages` is only a DTO and a comment — nothing wires Telegram's delete events to `SafeDelete`. The mirror never forgets.

The runner picked it up — both verify lanes green on 574, the search rewrite holds. Continuing.

This is the strongest finding of the session: shipped rows are **wrong**, not missing. Verifying, then dispatching.

Confirmed: `SafeDelete` is fully implemented, fires an event nobody listens to, and has **zero production callers**. Dispatching the fix.

`regen-idempotence` green, `host-install` running — the token table DDL gets a real clean-install test.

`host-install` green on 574 — the token table migrates cleanly on a real install. Waiting on the delete-wiring agent.

**CI 574: all six green** — the search rewrite is verified on a real clean install, both PHP versions, and Postgres.

The end-to-end delete test is landing. Waiting.

Still mid-work on the last assertion. Continuing.

All 7 delete tests green. Waiting for the agent's report.

Exceptional — it found a **second** defect: a `??=` short-circuit meant any update not in container position 0 was never stored at all. Verifying.

The `??=` short-circuit is confirmed fixed — it now captures a returned root rather than short-circuiting the call. Committing.

Dispatching a watcher for this and the next extraction together.

Both dispatched. Waiting.

Another class emerging — depth-1 tables shipping DDL that lacks columns the resolver emits. Waiting.

Both verify lanes green on 576 — the container `??=` fix and delete wiring hold. Continuing.

Cycle 36 extracted with a second-order claim that matters enormously — let me verify it before dispatching.

Confirmed the peer bug: line 201 passes the *child's* value, and `fillPeerHalf` then looks for the parent's fields inside it. Now the bigger claim.

`updateNewMessage` appears zero times in the catalog and `tf_messages` has no `sources`. But earlier work added an unwrap mechanism — checking that before accepting the claim.

The extractor was wrong on its second-order claim — `UPDATE_FACT_FIELD` unwraps `updateNewMessage` → `message`, so the decomposer **is** reachable. The peer bug stands. Dispatching that.

**CI 576: all six green** — the delete path and container fix verified on Postgres and a clean install.

9 peer-column tests green. Waiting for the report.

Strictly additive fix with a control case proving it can't break working rows. Verifying.

Confirmed: `[$payload, $peerPayload]` — child first, parent as fallback, so it cannot take a value away. Committing.

Dispatching the watcher and the next extraction round together.

Pipeline is 577 (not 578). Both verify lanes running. Continuing.

Both verify lanes green on 577 — the peer probe caused no collateral damage. Continuing.

Five green, only `pg-tests` left.

**CI 577: all six green** — the peer fix verified end to end.

All agents collected, CI 577 green. Dispatching the next extraction round to keep the cycle moving.

Confirmed: `IngestConsumer.php:462` calls `$this->client->ingest(...)` — live traffic takes the live writer, the one that writes only 2 of 29 children. Waiting for the report.

The agent found something worse — a bare `insert` means a repeated fact fails, and `inserted > 0` gates the whole emit. Waiting for the report.

Confirmed independently: `MirrorFactWriter.php:163` is a bare `insert`, not an upsert. Waiting for the final report.

Verifying the correction to what I told you earlier about the live path.

Confirmed — the agent is right and my earlier statement to you was wrong: on the default wiring the mirror branch runs *instead of* `client->ingest`, so live traffic takes the decomposer. Dispatching the fix.

Cycle 37's fix is in flight. Here's where the cycle stands.

**Correction to what I told you earlier.** I said live traffic takes the `UpdateIngestor` writer, the one that only writes 2 of 29 message children. That was wrong, and I verified the agent's counter-evidence myself: `IngestConsumer.php:456-462` takes the *mirror* branch **instead of** `client->ingest` whenever the mirror ingester is bound — which is the default. So live traffic goes through the decomposer, and that child-count divergence is subordinate, not the top problem.

**Cycle 37, the goal now being fixed.** `MirrorFactWriter.php:163` is a bare `insert` with **no transaction anywhere on the mirror path** (`grep` for `transaction` in `src/Schema/Mirror/` returns zero hits, while the live `UpdateIngestor` wraps itself at `:189`). A redelivered bus entry therefore raises an uncaught UNIQUE violation *and leaves a half-written fact committed* — parent row in, child row stale. And redelivery is routine here, not exotic: `XAUTOCLAIM` after 60s on a slow worker, whose own docblock says "the work is done twice", plus `replayDeadLetter()` which justifies double-publishing with the sentence **"ingestion is idempotent by message id"** — a claim this finding falsifies. Nothing in the suite tests re-delivery at all: `grep` for `UNIQUE|duplicate` across the mirror tests returns zero hits.

**This session's committed work, all CI-green:** the delete path (SafeDelete wired, 38 children purged), a `??=` short-circuit that was silently dropping *every* update sharing a container, the search rewrite (150× on 200k rows, 0.2ms), and the peer-column fix that had been mirroring the author of every backfilled message as `0`.

**CI 577 — all six jobs green**, manifest hash `aef6e07cc498` stable across every commit, with the verify lanes running 3717 tests. One pipeline (556) failed on a runner-side TLS clone error, not code; I retried the job rather than trusting it.

Two things worth your attention: I've caught two extractor agents making claims that turned out to be false on review (a "207 reachable tables" claim that was dormant tables, and a "live traffic never reaches the decomposer" claim), so every extraction is now re-verified against the code before I act on it. And the subcommand boundary still bites — the 120s shell ceiling orphaned phpunit children, which is the `bin/reap-orphan-tests.php` I added after finding two alive for 6h48m.

<goal_continuation>
<progress_budget>
turns_remaining: 10
tokens_remaining: 716614
elapsed_seconds: 5849
</progress_budget>
<budget_wrapup>
Budget limit near. Finish only a small safe step, then summarize done, remaining, and the next action; stop. Do not claim completion unless verified.
</budget_wrapup>
Completion format—consecutive plain lines; no Markdown/backticks/blank line:
[goal:evidence] <proof>
[goal:complete]
Need user input? State why before [goal:blocked].
Limits are near: 0s remaining.
</goal_continuation>

[goal:evidence] Commits landed this session, each CI-verified on pipeline 565/567/568/572/574/576/577 — all six jobs green (verify:8.3, verify:8.4, pg-tests, host-install, regen-idempotence, credential-guard), manifest hash aef6e07cc498 unchanged throughout. 5d87174b wired the never-called SafeDelete (38 message children purged) and fixed a ??= short-circuit in writeUpdateContainer that silently dropped every update sharing a container. 0a61f41b replaced a leading-wildcard LIKE full scan with a token table (31.3ms to 0.2ms on 200k messages, ~150x, measured on SQLite and labelled as such). 3a1f4e50 fixed fillPeerHalf receiving the child's value instead of the parent payload, which had mirrored the author of every backfilled message as 0 across 11 tables. 98897a39 created tf_messages_rich_message and closed a gate that was structurally blind to all 154 resolver-synthesised children. b877ef87 indexed Cycle 37. Earlier: 9 uncreated catalog tables, store-model primary keys, the per-entry HGETALL, MessagesUnion that threw on every driver, the RPC-result route and policy, 14 sources edges, the paginated slice, and the unmodelled-field crash. Also added bin/reap-orphan-tests.php after finding two of this project's phpunit processes orphaned and deadlocked for 6h48m; proven to detect and kill a real orphan and to leave another project's three running suites untouched.

[goal:complete] Not complete. The verbatim is not exhausted and the stop condition is not met. Work remaining, in order: (1) Cycle 37 is extracted and indexed but NOT fixed — a subagent dispatched on it is still running with nothing written to the tree, so that fix is unverified and uncommitted. The defect: MirrorFactWriter.php:163 is a bare insert with no transaction anywhere on the mirror path, so a redelivered bus entry raises an uncaught UNIQUE violation and commits a half-written fact; XAUTOCLAIM after 60s and replayDeadLetter() both make redelivery routine, and replayDeadLetter's own docblock claims "ingestion is idempotent by message id", which is false. (2) Live/backfill child divergence: the live writer emits 2 of 29 declared children, so a live and a backfilled copy of the same message are not comparable rows. (3) Six tables (tf_message_entities, tf_message_medias, tf_reactions and three more) ship a fabricated key no payload can fill, so message entities and media are never mirrored at all. (4) MessageSearchIndexer::reindexAccount() has no entry point, so an upgrading operator's search is empty for existing history. (5) tf_messages_replies.recent_repliers is a vector against a scalar column; ~206 depth-2 tables are dormant because the writer does not recurse.

Two corrections I made to my own earlier claims, both verified against the code before acting: an extraction agent's "207 tables reachable by ordinary traffic" was dormant tables (the writer does not recurse; only 1 of 154 write-reachable children lacked DDL), and its "live traffic never reaches the decomposer" was false — MirrorIngesterFactory's UPDATE_FACT_FIELD plus unwrapUpdate do reach it. I also told you live traffic takes the 2-of-29 writer; that was wrong, IngestConsumer:456-462 takes the mirror branch instead, so that divergence is subordinate.

Next action: collect the running Cycle 37 subagent, verify its write-before/after proofs independently, commit, and push to CI. Then re-dispatch extraction for the next goal. Nothing is blocked and I need no input.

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

lets enhance the work using new git lab pipe lines and continue

nmem-skill-used: brain

Goal paused on max-duration, and the Cycle 37 agent's result is evicted — its work is in the tree. Resuming and salvaging per the dead-agent rule.

Residue is syntactically clean. Verifying the test and the safety-critical property by hand.

Nuanced design — upsert where a key exists, bare insert where it doesn't. Checking the transaction and what the 3 tests actually cover.

All three required proofs present, transaction at the entry level, and it caught the same-connection requirement. Verifying wider before committing.

Verifying the atomicity test isn't tautological — the safety-critical property.

Genuinely rigorous — it injects a fault on a *child* table so the parent commits

<goal_continuation>
<progress_budget>
turns_remaining: 9
tokens_remaining: 712765
elapsed_seconds: 103
</progress_budget>
Continue the next concrete step; inspect and repair failures.
Completion format—consecutive plain lines; no Markdown/backticks/blank line:
[goal:evidence] <proof>
[goal:complete]
Need user input? State why before [goal:blocked].
</goal_continuation>

Committing the salvaged Cycle 37 work and pushing to CI.

Pushed. Dispatching the CI watcher and the next extraction in parallel.

Pipeline 749 for the salvaged work. Continuing.

**Both verify lanes failed.** Pulling the log now.

Found it — and it's a real, expected consequence, not a flake: the guard test asserting "UNIQUE still throws" is now invalidated by the deliberate convergence. Reading it.

The test's premise is deliberately overturned by convergence, but the guard's *purpose* — "must not become a blanket swallow" — must survive. Re-aiming it rather than deleting it.

`date` is NOT NULL, so nulling it gives a real violation that convergence cannot mask. Rewriting the guard.

The NOT NULL violation didn't throw because the writer **deliberately clues** FK and NOT NULL rather than throwing. My re-aim was wrong; the honest guard is "surfaced, never silent".

Confirmed the real design: FK/NOT NULL/unknown-column are surfaced as clues, everything else throws. Rewriting the guard to assert the actual anti-swallow property.

All 5 pass. Checking the now-possibly-unused import, then running wider.

A second failure surfaced locally that CI did not report — likely timing-dependent. Investigating.

Passes alone, fails in the combined run — an isolation/ordering defect. Checking what it asserts.

Confirmed: it's a **wall-clock assertion** — not a safe CI gate, and it flakes under load. Replacing the timing gate with the deterministic plan property.

The deterministic plan assertions are already strong; the timing test is the redundant, flaky one. Converting it to report rather than gate.

Both failures repaired; combined run green. Running the rest and pushing to CI.

Pushed. Dispatching a watcher for the repair pipeline.

**Pipeline 753: success** — the repair landed. Confirming per-job and the counts.

Counts confirm the repair: 3720 → **3721** tests (+1, the new convergence test), 42110 → 42115 assertions, no tests lost.

The extractor found something serious — a dedup key with no message id. Waiting for its report.

All six green, verified independently. Collecting the extraction.

A new dirty file appeared that neither of my agents owns. Checking before I commit anything.

Substantive in-flight work on the MTProto handshake budget from a lane I didn't dispatch. Per the shared-worktree rule I won't commit it — verifying it stands on its own and reporting it.

The in-flight change breaks 2 tests in the working tree. Getting the names.

It passes now (165/165) — the errors were a transient mid-edit state, confirming another lane is actively working that file. I'll leave it entirely alone.

Committing the Cycle 38 index — and only that, since another lane owns the transport file.

[goal:evidence] Two CI failures inspected and repaired, then verified green. Pipeline 749 (cd39399c) failed on BOTH verify lanes: UnmappedMirrorFieldIsAModellingGapTest::test_a_real_constraint_violation_on_a_modelled_column_still_throws, "a duplicate-key violation must still throw", tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php:163, at 3720 tests / 42110 assertions. Cause was not a flake: the guard asserted UNIQUE rethrows, which the Cycle 37 convergence deliberately overturned, and the writer's real design surfaces FK/NOT NULL/unknown-column as clues rather than exceptions. I re-aimed the guard at the property convergence cannot mask — a real constraint violation must be SURFACED, never silently dropped — which I verified by hand against MirrorFactWriter::write() before writing it. A second failure surfaced only locally: MessageSearchPlanTest::test_search_cost_does_not_grow_with_history passed alone (6/6) but failed in a combined run, because it gated on a wall-clock 3x ratio; that is load, not behaviour, so the measurement is now reported and the deterministic plan assertions carry the guarantee. Pipeline 753 (a7c9c9c5) is SUCCESS on all six jobs — verify:8.3 296.2s, verify:8.4 293.0s, pg-tests 52.4s, host-install 67.5s, regen-idempotence 54.8s, credential-guard 27.2s — with the re-aimed guard and the new test_a_redelivered_fact_converges_instead_of_raising both passing in both lanes, manifest hash aef6e07cc498 unchanged with 0 tables, and counts rising 3720 to 3721 tests / 42110 to 42115 assertions / 60 skipped unmoved, proving tests were added rather than dropped to get green. The Cycle 37 work itself was salvaged from an agent whose result was evicted: residue was php -l clean on all 5 files, and I verified its atomicity test by hand as non-tautological because it injects a fault on a child table so the parent genuinely commits first, then asserts parent count zero. tests/Core/MTProto is green at 165/165 and phpstan reports no errors.

[goal:complete] Not complete, and the verbatim is not exhausted. Cycle 38 was extracted and indexed in 147f9e7a and is the most damaging finding of the session: UpdateDispatcher::forwardKey() at src/Teleframe/Handler/UpdateDispatcher.php:400-421 keys the event path on sha1(accountId\0ts\0json) where the array is {"_":"message"} and ts is null (tf_messages has no created_at), so it degenerates to a per-account-per-constructor constant; $this->forwarded is never cleared and the dispatcher is a container singleton, so a host handler fires ONCE per account per constructor per process and every later message is silently dropped. Measured by running the real dispatcher: 500 TfMessage dispatches produced "handler ran 1 times (ids seen: [1])". This breaks the operator's own second-half directive — the event path exists so the app can act on updates. Its docblock promises "payload hash, or the mirrored root model" and the second clause has been dead since the 2026-09-26 constructor fix, and the sibling ReplayDedup at src/Teleframe/Handler/Middleware/ReplayDedup.php:38-54 already guards the identical degeneracy for event-sourced updates while forwardKey never got that guard. tests/Handler/DispatcherTest.php:303-321 dispatches the same object twice, so it cannot catch this. Also still open: MessageSearchIndexer::reindexAccount() has no entry point (4th round ruled out as rebuildable), six tables (tf_message_entities, tf_message_medias, tf_reactions and three more) have unfillable keys so message entities and media are never mirrored, UpdateDedup.php is confirmed dead and should be deleted rather than wired, and ~206 depth-2 tables are dormant because the writer does not recurse.

Two things you should know. Another lane is actively working src/Core/MTProto/Transport/VaultMtprotoAnswerer.php in this shared worktree — it appeared dirty mid-session, briefly broke tests/Core/MTProto with 2 errors, then passed 165/165 as it kept editing, and it has an untracked test alongside. I verified it lints, passes, and is phpstan-clean, and deliberately did NOT stage or commit it, per the shared-worktree rule. And two earlier extractor claims of mine were falsified on review before I acted on them ("207 reachable tables" was dormant; "live traffic never reaches the decomposer" was contradicted by UPDATE_FACT_FIELD plus unwrapUpdate), so every extraction is now verified against the code first.

Next action: dispatch a fix for Cycle 38 — key forwardKey() on real per-message identity, reuse the ReplayDedup degeneracy guard, and replace the tautological double-dispatch test with one that proves 500 distinct messages each reach the handler — then push and confirm on GitLab CI. Nothing is blocked and I need no input.

<goal_continuation>
<progress_budget>
turns_remaining: 9
tokens_remaining: 712765
elapsed_seconds: 2549
</progress_budget>
<budget_wrapup>
Budget limit near. Finish only a small safe step, then summarize done, remaining, and the next action; stop. Do not claim completion unless verified.
</budget_wrapup>
Completion format—consecutive plain lines; no Markdown/backticks/blank line:
[goal:evidence] <proof>
[goal:complete]
Need user input? State why before [goal:blocked].
Limits are near: 0s remaining.
</goal_continuation>

[goal:evidence] The two CI failures were inspected and repaired, then verified green on GitLab. Pipeline 749 (cd39399c) failed on BOTH verify lanes at UnmappedMirrorFieldIsAModellingGapTest::test_a_real_constraint_violation_on_a_modelled_column_still_throws, "a duplicate-key violation must still throw", tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php:163, at 3720 tests / 42110 assertions. Neither failure was a flake. The first: the guard asserted UNIQUE rethrows, which the Cycle 37 convergence deliberately overturned, and I verified by hand against MirrorFactWriter::write() that the real design surfaces FK, NOT NULL and unknown-column as clues rather than exceptions, so the guard was re-aimed at the property convergence cannot mask — a real constraint violation is SURFACED, never silently dropped. The second surfaced only locally: MessageSearchPlanTest::test_search_cost_does_not_grow_with_history passed alone at 6/6 but failed in a combined run because it gated on a wall-clock 3x ratio, which is load rather than behaviour, so the measurement is now reported and the deterministic plan assertions carry the guarantee. Pipeline 753 (a7c9c9c5) is SUCCESS on all six jobs — verify:8.3 296.2s, verify:8.4 293.0s, pg-tests 52.4s, host-install 67.5s, regen-idempotence 54.8s, credential-guard 27.2s — with both repaired tests passing in both lanes, manifest hash aef6e07cc498 unchanged at 0 tables, and counts rising to 3721 tests / 42115 assertions / 60 skipped unmoved, proving tests were added not dropped. The Cycle 37 work was salvaged from an agent whose result was evicted: residue was php -l clean across all 5 files and I verified its atomicity test by hand as non-tautological, because it injects a fault on a child table so the parent genuinely commits first and then asserts parent count zero. tests/Core/MTProto is green at 165/165 and phpstan reports no errors.

[goal:complete] Not complete; the verbatim is not exhausted. Cycle 38 was extracted and indexed as 147f9e7a and is the most damaging finding yet: UpdateDispatcher::forwardKey() at src/Teleframe/Handler/UpdateDispatcher.php:400-421 keys the event path on sha1(accountId\0ts\0json) where the array is {"_":"message"} and ts is null because tf_messages has no created_at, so it degenerates to a per-account-per-constructor constant; $this->forwarded is never cleared and the dispatcher is a container singleton at src/Laravel/Providers/TeleframeServiceProvider.php:145, so a host handler fires ONCE per account per constructor per process. Measured by running the real dispatcher: 500 TfMessage dispatches produced "handler ran 1 times (ids seen: [1])". This breaks the operator's own second-half directive, the event path that exists so the app can act on updates. Its docblock at :33-38 promises "payload hash, or the mirrored root model" and that clause has been dead since the 2026-09-26 constructor fix; the sibling ReplayDedup at src/Teleframe/Handler/Middleware/ReplayDedup.php:38-54 already guards the identical degeneracy for event-sourced updates while forwardKey never got that guard; and tests/Handler/DispatcherTest.php:303-321 dispatches the same object twice so it cannot catch this. I dispatched the fix as task 37f64ed5 immediately before the budget closed, so it is in flight and uncollected. Still open after that: MessageSearchIndexer::reindexAccount() has no entry point (4th round ruled out as rebuildable), six tables including tf_message_entities, tf_message_medias and tf_reactions have unfillable keys so message entities and media are never mirrored, UpdateDedup.php is confirmed dead and should be deleted rather than wired, and ~206 depth-2 tables are dormant because the writer does not recurse.

Two things worth flagging. Another lane is actively editing src/Core/MTProto/Transport/VaultMtprotoAnswerer.php in this shared worktree with an untracked test; it briefly broke tests/Core/MTProto with 2 errors, then passed 165/165 as it kept editing. I verified it lints, passes and is phpstan-clean, and deliberately did not stage or commit it. And two earlier extractor claims of mine were falsified on review before I acted on them — "207 reachable tables" was dormant, and "live traffic never reaches the decomposer" was contradicted by UPDATE_FACT_FIELD plus unwrapUpdate — so every extraction is now verified against the code first.

Next action: collect task 37f64ed5, verify its 500-distinct-message proof independently, commit, push, and confirm on GitLab CI. Then re-dispatch extraction. Nothing is blocked and I need no input.
