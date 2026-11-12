# Writing Plans

## Overview

Write comprehensive implementation plans assuming the engineer has zero context for our codebase and questionable taste. Document everything they need to know: which files to touch for each task, code, testing, docs they might need to check, how to test it. Give them the whole plan as bite-sized tasks. DRY. YAGNI. TDD. Frequent commits.

Assume they are a skilled developer, but know almost nothing about our toolset or problem domain. Assume they don't know good test design very well.

**Announce at start:** "I'm using the writing-plans skill to create the implementation plan."

**Context:** If working in an isolated worktree, it should have been created via the `superpowers:using-git-worktrees` skill at execution time.

**Save plans to:** `.brain/plans/YYYY-MM-DD-<feature-name>.md`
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

**"Plan complete and saved to `.brain/plans/<filename>.md`. Two execution options:**

**1. Subagent-Driven (recommended)** - I dispatch a fresh subagent per task, review between tasks, fast iteration

**2. Inline Execution** - Execute tasks in this session using executing-plans, batch execution with checkpoints

**Which approach?"**

**If Subagent-Driven chosen:**
- **REQUIRED SUB-SKILL:** Use superpowers:subagent-driven-development
- Fresh subagent per task + two-stage review

**If Inline Execution chosen:**
- **REQUIRED SUB-SKILL:** Use superpowers:executing-plans
- Batch execution with checkpoints for review

<!-- INTEGRATED BY THIS PROJECT (mission 82). Canonical artifact root: every
     agent-written artifact lands under docs/ or data/*.tsv. The upstream paths
     docs/superpowers/* and .claude/cache/* are NON-CANONICAL here and were
     remapped to .brain/specs/, .brain/plans/ and .brain/agent-runs/ so artifacts land
     where the gates can see them. Provenance: docs/skills-index.md -->


Base directory for this skill: /home/me/.agents/skills/writing-plans
Relative paths in this skill (e.g., scripts/, references/) are relative to this base directory.

we have done a very bad programing i need you to change it. i should have asked for listing all mtproto end points and making sure any update comes to those end points are insertable into the relational database dedicated and created and my intent was this but i asked for nf 5 validation and then making sure the update happens in live app but the correct set of tests are these and they are related in a way that lets agents figure out the correct shape of data and therfore they can make the mirror i asked for and the reason is obvious we want to sotre all telegram data since this package is goiing to be used in inductrial level for customre panagment and several other apps it might need the full history just in hand to act on it so the database we must make is the final version of fully foeign key integrated that actaully can insert wihout error and i realized most of the tests taht other agents have been written here is not gonna be useful but now that we have all these you can use them to make what i intended fster and also we should have use mysql database in advanced in uint tests so if a forignkey fails it hits things all so agent wont ever made the assumtion that its work is correct without hard evidance and now i need you to make a plan for me to let me solve this

I'll start by getting oriented in the repo before planning anything.

I have the shape of the repo. Let me take the last measurements the plan needs to be honest — the current red baseline and what MySQL infrastructure actually exists.

[automatic recovery] Your previous turn failed before producing output (status 400). This is attempt 2 of 5. You are now running on fallback model auto/coding:reliable. Do not apologise and do not restart the task. Re-read your last state and carry on.

Picking up where the interrupted run left off. Three last facts the plan will assert, then I write it.

[automatic recovery] Your previous turn failed before producing output (status 400). This is attempt 1 of 5. Continue on the same model. Do not apologise and do not restart the task. Re-read your last state and carry on.

[automatic recovery] Your previous turn failed before producing output (status 400). This is attempt 2 of 5. You are now running on fallback model auto/coding:reliable. Do not apologise and do not restart the task. Re-read your last state and carry on.

Baseline captured: **711 tests, 6 errors, 17 failures, 2 skipped** across Schema+Ingest+Mirror. Let me get the failing test names, then write the plan.

The suite run exceeded its timeout — that itself is a finding. Let me get the failing test names from the smaller directories separately.

Baseline is now measured. Two claims from the repo's own notes need verifying before I put them in a plan.

Both `tf_message_actions` defects the repo's notes list as "next goal" are already fixed (`9f23260b`, peer-scoped PK). Let me confirm the Ingest baseline, then write.

I have every fact the plan needs, including the actual root cause of the red tree. Writing the plan now.

Root cause of the red tree is now measured, not assumed. Writing the plan.

[automatic recovery] Your previous turn failed before producing output (status 400). This is attempt 2 of 5. You are now running on fallback model auto/coding:reliable. Do not apologise and do not restart the task. Re-read your last state and carry on.

[automatic recovery] Your previous turn failed before producing output (status 400). This is attempt 2 of 5. You are now running on fallback model auto/coding:reliable. Do not apologise and do not restart the task. Re-read your last state and carry on.

All measurements are in. Writing the plan — part 1 of2.

Part 1 written. Appending Phase 1 — the MySQL truth track, which is the operator's hard-evidence demand.

Phase 1 landed. Now Phase 2 — the endpoint inventory, which is the operator's primary ask.

Phase 2 in. Now Phase 3 — the insertability proof, plus Phase 4, Phase 5, and the handoff.

Two defects in my own plan to fix before handoff — the staleness check I wrote is buggy, and `EndpointCoverage`'s signatures don't match its own test.

Now the fix — one class, one consistent API:

Now the generator's call site and the Interfaces block:

Now the buggy staleness check — replacing it with the correct `--check` shell-out:

One more consistency fix — `HasEndpointFixtures::classifiedEndpoints()` must unwrap the object:

I'm using the writing-plans skill to create the implementation plan.

**Plan complete and saved to `docs/superpowers/plans/2026-10-04-endpoint-coverage-and-mysql-truth.md`** (3,083 lines, 12 tasks, 73 bite-sized steps, 6 phases). Also reachable at `.brain/plans/`.

## What I measured first, because the plan is only as good as its baseline

| finding | evidence |
|---|---|
| **178 `update*` endpoints exist; 9 are named anywhere in the mirror catalog** | parse of `TL_telegram_v227.tl`; recursive scan of `mirror-catalog.json` |
| **The tree is red right now: 711 tests, 6 errors, 17 failures** | completed `phpunit tests/Schema tests/Ingest tests/Mirror` run |
| **`grep -c mysql .gitlab-ci.yml` → `0`.** No `tests/MySql/`. Every FK claim in this repo is proven on SQLite with a pragma | measured |
| **`tests/Ingest` exceeded a 400s *and* a 1500s bound** | two killed runs |
| MySQL 8.4.11 *is* available locally, `sudo mysql` authenticates | measured |

Your instinct about the tests was right, and I found why: `MySqlDialPortabilityTest` says in its own docblock that it *"READS SOURCE only — no schema builder, no database, no connection."* It is a scanner, not a gate. MySQL refuses migrations for errors 3780/6125/1059/1170/1101 that SQLite cannot express at all — so a constraint can pass every FK test here and still be refused by the engine that will hold the data.

## The two structural findings worth your attention

**The root cause of the red tree is a value collision, not a broken migration.** `RelationIntegrityTest.php:57` defines `ACCOUNT = 41`, `:73` defines `ACCOUNT_TENANT = 1724372757`, and the tenant FKs target `user_id`. So children write `account_id = 41` while the only parent has `user_id = 1724372757` — no parent exists. Separately, `insertAccount()` is called by 2 of 14 methods. Both are fixture defects; the 265 constraints are correct.

**Two items Cycle45 lists as "next goal" are already fixed** — `9f23260b` (the `Vector<long>` TypeError) and the peer-scoped PK at `2026_09_29_000100:210`. I verified both rather than carrying them forward.

## Where I pushed back on the scope

This is four independent subsystems, and I said so in a Scope Check rather than pretending otherwise. The load-bearing argument for one document: **Phase 3 is meaningless without Phase 1** — an insertability proof run only on SQLite proves the row satisfies a pragma-off schema, which is the exact vacuous-green trap this repo has fallen into three times.

I also left **~174 provider rows deliberately red** in Task 3.1, counted rather than papered over with invented payloads. That backlog is the real state, and making it green in one task would produce a suite describing a mirror nobody built.

The self-review found **three defects in my own plan** (a staleness gate that compared a file to itself, an inconsistent `EndpointCoverage` API, a wrong return type) — all fixed inline and recorded.

Two things I did not do: capture your message as a verbatim in `docs/verbatim.md` (the doctrine wants that indexed; your words are quoted verbatim inside the plan, but the archive itself is untouched), and I have not run CI or committed anything.

**Two execution options:**

**1. Subagent-Driven (recommended)** — I dispatch a fresh subagent per task, review between tasks, fast iteration. Given12 tasks with clean file boundaries, this fans out well.

**2. Inline Execution** — execute tasks in this session with checkpoints for review.

Which approach?
