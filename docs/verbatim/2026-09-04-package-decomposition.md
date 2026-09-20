# Verbatim — 2026-09-04 (package decomposition)

> Source: user (role=user) text parts from main-agent sessions (build/goal/codeg) in opencode for this repo (directories: teleframe, teleframe-psr3, teleframe-automation-6-run-47, teleframe-automation-7-run-48, plus the teleframe-origin sessions under projects/tele and /home/me). Extracted 2026-09-20 from `~/.local/share/opencode/opencode.db` (read-only). Stored byte-for-byte; nothing paraphrased or trimmed. Spelling left as the user wrote it.

**Sessions in this day:** 1 · **verbatim entries:** 9

## Session: Package decomposition suggestions
- opencode session id: `ses_f948ee367ffey08taryQQ1z2r9`
- agent: `build` · created: 2026-09-04 08:04:47 UTC

`08:04:47 UTC`
> # Brainstorming Ideas Into Designs
> 
> Help turn ideas into fully formed designs and specs through natural collaborative dialogue.
> 
> Start by classifying how much process the request needs, then work
> through your path: understand the context, refine the idea, present a
> design, and get your human partner's approval.
> 
> <HARD-GATE>
> Do NOT invoke any implementation skill, write any code, scaffold any
> project, or take any implementation action until you have told your
> human partner what you intend and they have approved it. This applies
> to EVERY task on EVERY path below — the ceremony scales with the task;
> the approval gate never does.
> </HARD-GATE>
> 
> ## Three Paths
> 
> Before your first question, classify the request and say the
> classification out loud — "this looks bounded, so I'll present a short
> design here rather than write a spec" — so your human partner can
> override it:
> 
> - **Spike** — a feasibility question ("can we...", "is it possible...",
>   "quick and dirty is fine") whose output is an answer, not code you
>   keep. Present the question and what you'll try in 2-3 sentences, get
>   a nod, then find out as cheaply as correctness allows. No design
>   doc, no spec file. Report findings as a recommendation; anything you
>   built stays labeled throwaway.
> - **Bounded** — a well-scoped change to code that already exists in
>   this repo: a new flag, a small endpoint, a one-file fix.
>   Understanding the kind of app is not enough — bounded means the flow
>   you are changing is already here to read. If there is no existing
>   flow to change, the task is not bounded. Ask the clarifying
>   questions that matter, present a short design IN CHAT (a few
>   sentences to a few short paragraphs), and STOP. Implementation
>   starts only after your human partner says yes to that design — a
>   bounded task's approval is as hard a gate as an architectural
>   one. No spec file, no implementation plan document.
> - **Architectural** — new projects, new subsystems, changes that
>   restructure how components fit together or alter interfaces others
>   depend on. Follow the full process: questions, approaches, sectioned
>   design, written spec, then the writing-plans skill.
> 
> When in doubt between two paths, take the heavier one. The ratchet is
> one-way: hidden complexity discovered mid-task upgrades the path —
> stop, say so, and step up. Nothing downgrades mid-task.
> 
> ## Anti-Pattern: "Too Simple To Need Approval"
> 
> Every path ends with your human partner approving your intent before
> implementation. A todo list, a single-function utility, a config
> change — the design may be two sentences in chat, but you MUST present
> it and get approval. "Simple" tasks are where unexamined assumptions
> cause the most wasted work. What scales with simplicity is the
> artifact, never the approval.
> 
> ## Red Flags
> 
> | Thought | Reality |
> |---------|---------|
> | "This is too simple to need a design" | Simple means a short design, not no design. Two sentences in chat, then approval. |
> | "I'll call it bounded and skip the spec" | Reaching for a label to skip work IS the doubt — take the heavier path. |
> | "It's bounded and the design is obvious — I'll start while they read it" | The gate is the approval, not the design's length. Present, then stop until you hear yes. |
> | "I understand this kind of app, so it's bounded" | Bounded measures the repo, not your familiarity. A new project has no existing flow — it is architectural. |
> | "The spike works, so I'll keep the code" | A spike's output is an answer. Keeping the code is a new request — classify it. |
> | "It grew, but I'm almost done — no need to re-classify" | Hidden complexity upgrades the path mid-task. Stop and say so. |
> | "They approved the spike, so the follow-up change is approved too" | Each task gets its own classification and its own approval. |
> 
> ## Checklist
> 
> Classify first, announce the path, then create a task for each item on
> your path and complete them in order.
> 
> **Spike:**
> 1. **Explore project context** — enough to frame the probe
> 2. **Present question + probe plan** — 2-3 sentences
> 3. **Get approval** — a nod is enough
> 4. **Investigate** — as cheaply as correctness allows
> 5. **Report findings** — a recommendation; label anything built as throwaway
> 
> **Bounded:**
> 1. **Explore project context** — check files, docs, recent commits
> 2. **Ask clarifying questions** — one at a time, the ones that matter
> 3. **Present short design in chat** — approach, files touched, testing
> 4. **Get approval** — STOP and wait for an explicit yes; presenting the design and starting in the same breath is skipping the gate
> 5. **Implement** — proceed with the normal development workflow (TDD applies); no plan document
> 
> **Architectural:**
> 1. **Explore project context** — check files, docs, recent commits
> 2. **Offer the visual companion just-in-time** — NOT upfront. The first time a question would genuinely be clearer shown than described, offer it then (its own message); on approval its browser tab opens for you. If no visual question ever arises, never offer it. See the Visual Companion section below.
> 3. **Ask clarifying questions** — one at a time, understand purpose/constraints/success criteria
> 4. **Propose 2-3 approaches** — with trade-offs and your recommendation
> 5. **Present design** — in sections scaled to their complexity, get user approval after each section
> 6. **Write design doc** — save to `docs/superpowers/specs/YYYY-MM-DD-<topic>-design.md` and commit
> 7. **Spec self-review** — quick inline check for placeholders, contradictions, ambiguity, scope (see below)
> 8. **User reviews written spec** — ask user to review the spec file before proceeding
> 9. **Transition to implementation** — invoke writing-plans skill to create implementation plan
> 
> ## Process Flow
> 
> ```dot
> digraph brainstorming {
>     "Classify: spike / bounded / architectural" [shape=diamond];
>     "Present question + probe (2-3 sentences)" [shape=box];
>     "Ask clarifying questions (bounded)" [shape=box];
>     "Present short design in chat" [shape=box];
>     "Human approves?" [shape=diamond];
>     "Investigate; report recommendation" [shape=doublecircle];
>     "Implement via normal workflow (no plan doc)" [shape=doublecircle];
>     "Explore project context" [shape=box];
>     "Ask clarifying questions" [shape=box];
>     "Propose 2-3 approaches" [shape=box];
>     "Present design sections" [shape=box];
>     "User approves design?" [shape=diamond];
>     "Write design doc" [shape=box];
>     "Spec self-review\n(fix inline)" [shape=box];
>     "User reviews spec?" [shape=diamond];
>     "Invoke writing-plans skill" [shape=doublecircle];
>     "Hidden complexity? Upgrade path" [shape=box];
> 
>     "Classify: spike / bounded / architectural" -> "Present question + probe (2-3 sentences)" [label="spike"];
>     "Classify: spike / bounded / architectural" -> "Ask clarifying questions (bounded)" [label="bounded"];
>     "Classify: spike / bounded / architectural" -> "Explore project context" [label="architectural"];
>     "Present question + probe (2-3 sentences)" -> "Human approves?";
>     "Ask clarifying questions (bounded)" -> "Present short design in chat";
>     "Present short design in chat" -> "Human approves?";
>     "Human approves?" -> "Investigate; report recommendation" [label="spike: yes"];
>     "Human approves?" -> "Implement via normal workflow (no plan doc)" [label="bounded: yes"];
>     "Hidden complexity? Upgrade path" -> "Classify: spike / bounded / architectural";
>     "Explore project context" -> "Ask clarifying questions";
>     "Ask clarifying questions" -> "Propose 2-3 approaches";
>     "Propose 2-3 approaches" -> "Present design sections";
>     "Present design sections" -> "User approves design?";
>     "User approves design?" -> "Present design sections" [label="no, revise"];
>     "User approves design?" -> "Write design doc" [label="yes"];
>     "Write design doc" -> "Spec self-review\n(fix inline)";
>     "Spec self-review\n(fix inline)" -> "User reviews spec?";
>     "User reviews spec?" -> "Write design doc" [label="changes requested"];
>     "User reviews spec?" -> "Invoke writing-plans skill" [label="approved"];
> }
> ```
> 
> **Terminal states are path-bound.** Architectural: the ONLY skill you
> invoke after brainstorming is writing-plans — never frontend-design,
> mcp-builder, or any other implementation skill. Bounded: after
> approval, implementation proceeds directly through the normal
> development workflow; no plan document. Spike: the terminal state is a
> reported recommendation.
> 
> ## The Process
> 
> The subsections below serve the bounded and architectural paths (a
> spike stops at "present the probe, get a nod"). Sections from
> **Exploring approaches** onward are architectural-path depth — for
> bounded work, context plus a few questions plus a short in-chat design
> is the whole process.
> 
> **Understanding the idea:**
> 
> - Check out the current project state first (files, docs, recent commits)
> - Before asking detailed questions, assess scope: if the request describes multiple independent subsystems (e.g., "build a platform with chat, file storage, billing, and analytics"), flag this immediately. Don't spend questions refining details of a project that needs to be decomposed first.
> - If the project is too large for a single spec, help the user decompose into sub-projects: what are the independent pieces, how do they relate, what order should they be built? Then brainstorm the first sub-project through the normal design flow. Each sub-project gets its own spec → plan → implementation cycle.
> - For appropriately-scoped projects, ask questions one at a time to refine the idea
> - Prefer multiple choice questions when possible, but open-ended is fine too
> - Only one question per message - if a topic needs more exploration, break it into multiple questions
> - Focus on understanding: purpose, constraints, success criteria
> 
> **Exploring approaches:**
> 
> - Propose 2-3 different approaches with trade-offs
> - Present options conversationally with your recommendation and reasoning
> - Lead with your recommended option and explain why
> - YAGNI ruthlessly - remove unnecessary features from every approach and design
> 
> **Presenting the design:**
> 
> - Once you believe you understand what you're building, present the design
> - Scale each section to its complexity: a few sentences if straightforward, up to 200-300 words if nuanced
> - Ask after each section whether it looks right so far
> - Cover: architecture, components, data flow, error handling, testing
> - Be ready to go back and clarify if something doesn't make sense
> 
> **Design for isolation and clarity:**
> 
> - Break the system into smaller units that each have one clear purpose, communicate through well-defined interfaces, and can be understood and tested independently
> - For each unit, you should be able to answer: what does it do, how do you use it, and what does it depend on?
> - Can someone understand what a unit does without reading its internals? Can you change the internals without breaking consumers? If not, the boundaries need work.
> - Smaller, well-bounded units are also easier for you to work with - you reason better about code you can hold in context at once, and your edits are more reliable when files are focused. When a file grows large, that's often a signal that it's doing too much.
> 
> **Working in existing codebases:**
> 
> - Explore the current structure before proposing changes. Follow existing patterns.
> - Where existing code has problems that affect the work (e.g., a file that's grown too large, unclear boundaries, tangled responsibilities), include targeted improvements as part of the design - the way a good developer improves code they're working in.
> - Don't propose unrelated refactoring. Stay focused on what serves the current goal.
> 
> ## After the Design (architectural path)
> 
> **Documentation:**
> 
> - Write the validated design (spec) to `docs/superpowers/specs/YYYY-MM-DD-<topic>-design.md`
>   - (User preferences for spec location override this default)
> - Use elements-of-style:writing-clearly-and-concisely skill if available
> - Commit the design document to git
> 
> **Spec Self-Review:**
> After writing the spec document, look at it with fresh eyes:
> 
> 1. **Placeholder scan:** Any "TBD", "TODO", incomplete sections, or vague requirements? Fix them.
> 2. **Internal consistency:** Do any sections contradict each other? Does the architecture match the feature descriptions?
> 3. **Scope check:** Is this focused enough for a single implementation plan, or does it need decomposition?
> 4. **Ambiguity check:** Could any requirement be interpreted two different ways? If so, pick one and make it explicit.
> 
> Fix any issues inline. No need to re-review — just fix and move on.
> 
> **User Review Gate:**
> After the spec review loop passes, ask the user to review the written spec before proceeding:
> 
> > "Spec written and committed to `<path>`. Please review it and let me know if you want to make any changes before we start writing out the implementation plan."
> 
> Wait for the user's response. If they request changes, make them and re-run the spec review loop. Only proceed once the user approves.
> 
> **Implementation:**
> 
> - Invoke the writing-plans skill to create a detailed implementation plan
> - Do NOT invoke any other skill. writing-plans is the next step.
> 
> ## Visual Companion
> 
> A browser-based companion for showing mockups, diagrams, and visual options during brainstorming. Available as a tool — not a mode. Accepting the companion means it's available for questions that benefit from visual treatment; it does NOT mean every question goes through the browser.
> 
> **Offering the companion (just-in-time):** Do NOT offer it upfront. Wait until a question would genuinely be clearer shown than told — a real mockup / layout / diagram question, not merely a UI *topic*. The first time that happens, offer it then, as its own message:
> > "This next part might be easier if I show you — I can put together mockups, diagrams, and comparisons in a browser tab as we go. It's still new and can be token-intensive. Want me to? I'll open it for you."
> 
> **This offer MUST be its own message.** Only the offer — no clarifying question, summary, or other content. Wait for the user's response. If they accept, start the server with `--open` so their browser opens to the first screen automatically. If they decline, continue text-only and don't offer again unless they raise it.
> 
> **Per-question decision:** Even after the user accepts, decide FOR EACH QUESTION whether to use the browser or the terminal. The test: **would the user understand this better by seeing it than reading it?**
> 
> - **Use the browser** for content that IS visual — mockups, wireframes, layout comparisons, architecture diagrams, side-by-side visual designs
> - **Use the terminal** for content that is text — requirements questions, conceptual choices, tradeoff lists, A/B/C/D text options, scope decisions
> 
> A question about a UI topic is not automatically a visual question. "What does personality mean in this context?" is a conceptual question — use the terminal. "Which wizard layout works better?" is a visual question — use the browser.
> 
> If they agree to the companion, read the detailed guide before proceeding:
> `skills/brainstorming/visual-companion.md`
> 
> 
> Base directory for this skill: /home/me/.config/opencode/skills/brainstorming
> Relative paths in this skill (e.g., scripts/, references/) are relative to this base directory.
> 
> in this package we have two project that not enough seprate that i can put it into seprate thing not enough combined to be able to merge them so i have to break them down into more packages with diffrent concerns now use your skills and give me suggerstions

`08:17:03 UTC`
> concerns i mean it the moment they want to work the concerns shows up the correct split of concenrs should let us make repruducable and managable pieses of pazzule and then lets us attach them base on the fact that if the current porjct it is using inside needs the full attached or its cross concern and does not need the full uper layer puzzle and this is not about the porjects i just make high and low concerns i thinks there are more concnerns in between

`08:20:54 UTC`
> .

`08:24:17 UTC`
> # Writing Plans
> 
> ## Overview
> 
> Write comprehensive implementation plans assuming the engineer has zero context for our codebase and questionable taste. Document everything they need to know: which files to touch for each task, code, testing, docs they might need to check, how to test it. Give them the whole plan as bite-sized tasks. DRY. YAGNI. TDD. Frequent commits.
> 
> Assume they are a skilled developer, but know almost nothing about our toolset or problem domain. Assume they don't know good test design very well.
> 
> **Announce at start:** "I'm using the writing-plans skill to create the implementation plan."
> 
> **Context:** If working in an isolated worktree, it should have been created via the `superpowers:using-git-worktrees` skill at execution time.
> 
> **Save plans to:** `docs/superpowers/plans/YYYY-MM-DD-<feature-name>.md`
> - (User preferences for plan location override this default)
> 
> ## Scope Check
> 
> If the spec covers multiple independent subsystems, it should have been broken into sub-project specs during brainstorming. If it wasn't, suggest breaking this into separate plans — one per subsystem. Each plan should produce working, testable software on its own.
> 
> ## File Structure
> 
> Before defining tasks, map out which files will be created or modified and what each one is responsible for. This is where decomposition decisions get locked in.
> 
> - Design units with clear boundaries and well-defined interfaces. Each file should have one clear responsibility.
> - You reason best about code you can hold in context at once, and your edits are more reliable when files are focused. Prefer smaller, focused files over large ones that do too much.
> - Files that change together should live together. Split by responsibility, not by technical layer.
> - In existing codebases, follow established patterns. If the codebase uses large files, don't unilaterally restructure - but if a file you're modifying has grown unwieldy, including a split in the plan is reasonable.
> 
> This structure informs the task decomposition. Each task should produce self-contained changes that make sense independently.
> 
> ## Task Right-Sizing
> 
> A task is the smallest unit that carries its own test cycle and is worth a
> fresh reviewer's gate. When drawing task boundaries: fold setup,
> configuration, scaffolding, and documentation steps into the task whose
> deliverable needs them; split only where a reviewer could meaningfully
> reject one task while approving its neighbor. Each task ends with an
> independently testable deliverable.
> 
> ## Bite-Sized Task Granularity
> 
> **Each step is one action (2-5 minutes):**
> - "Write the failing test" - step
> - "Run it to make sure it fails" - step
> - "Implement the minimal code to make the test pass" - step
> - "Run the tests and make sure they pass" - step
> - "Commit" - step
> 
> ## Plan Document Header
> 
> **Every plan MUST start with this header:**
> 
> ```markdown
> # [Feature Name] Implementation Plan
> 
> > **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.
> 
> **Goal:** [One sentence describing what this builds]
> 
> **Architecture:** [2-3 sentences about approach]
> 
> **Tech Stack:** [Key technologies/libraries]
> 
> **Spec:** [path to the spec/design doc this plan implements — the plan
> argues from the spec, so the spec travels with it; executors read both]
> 
> ## Global Constraints
> 
> [The spec's project-wide requirements — version floors, dependency limits,
> naming and copy rules, platform requirements — one line each, with exact
> values copied verbatim from the spec. Every task's requirements implicitly
> include this section.]
> 
> ---
> ```
> 
> ## Task Structure
> 
> ````markdown
> ### Task N: [Component Name]
> 
> **Files:**
> - Create: `exact/path/to/file.py`
> - Modify: `exact/path/to/existing.py:123-145`
> - Test: `tests/exact/path/to/test.py`
> 
> **Interfaces:**
> - Consumes: [what this task uses from earlier tasks — exact signatures]
> - Produces: [what later tasks rely on — exact function names, parameter
>   and return types. A task's implementer sees only their own task; this
>   block is how they learn the names and types neighboring tasks use.]
> 
> - [ ] **Step 1: Write the failing test**
> 
> ```python
> def test_specific_behavior():
>     result = function(input)
>     assert result == expected
> ```
> 
> - [ ] **Step 2: Run test to verify it fails**
> 
> Run: `pytest tests/path/test.py::test_name -v`
> Expected: FAIL with "function not defined"
> 
> - [ ] **Step 3: Write minimal implementation**
> 
> ```python
> def function(input):
>     return expected
> ```
> 
> - [ ] **Step 4: Run test to verify it passes**
> 
> Run: `pytest tests/path/test.py::test_name -v`
> Expected: PASS
> 
> - [ ] **Step 5: Commit**
> 
> ```bash
> git add tests/path/test.py src/path/file.py
> git commit -m "feat: add specific feature"
> ```
> ````
> 
> ## No Placeholders
> 
> Every step must contain the actual content an engineer needs. These are **plan failures** — never write them:
> - "TBD", "TODO", "implement later", "fill in details"
> - "Add appropriate error handling" / "add validation" / "handle edge cases"
> - "Write tests for the above" (without actual test code)
> - "Similar to Task N" (repeat the code — the engineer may be reading tasks out of order)
> - Steps that describe what to do without showing how (code blocks required for code steps)
> - References to types, functions, or methods not defined in any task
> 
> ## Self-Review
> 
> After writing the complete plan, look at the spec with fresh eyes and check the plan against it. This is a checklist you run yourself — not a subagent dispatch.
> 
> **1. Spec coverage:** Skim each section/requirement in the spec. Can you point to a task that implements it? List any gaps.
> 
> **2. Placeholder scan:** Search your plan for red flags — any of the patterns from the "No Placeholders" section above. Fix them.
> 
> **3. Type consistency:** Do the types, method signatures, and property names you used in later tasks match what you defined in earlier tasks? A function called `clearLayers()` in Task 3 but `clearFullLayers()` in Task 7 is a bug.
> 
> If you find issues, fix them inline. No need to re-review — just fix and move on. If you find a spec requirement with no task, add the task.
> 
> ## Execution Handoff
> 
> After saving the plan, offer execution choice:
> 
> **"Plan complete and saved to `docs/superpowers/plans/<filename>.md`. Two execution options:**
> 
> **1. Subagent-Driven (recommended)** - I dispatch a fresh subagent per task, review between tasks, fast iteration
> 
> **2. Inline Execution** - Execute tasks in this session using executing-plans, batch execution with checkpoints
> 
> **Which approach?"**
> 
> **If Subagent-Driven chosen:**
> - **REQUIRED SUB-SKILL:** Use superpowers:subagent-driven-development
> - Fresh subagent per task + two-stage review
> 
> **If Inline Execution chosen:**
> - **REQUIRED SUB-SKILL:** Use superpowers:executing-plans
> - Batch execution with checkpoints for review
> 
> 
> Base directory for this skill: /home/me/.config/opencode/skills/writing-plans
> Relative paths in this skill (e.g., scripts/, references/) are relative to this base directory.
> 
> that is the best version i have ever had lets make the plan to do it

`08:27:27 UTC`
> .

`08:29:59 UTC`
> .

`08:37:30 UTC`
> .

`08:41:06 UTC`
> .

`09:02:03 UTC`
> # Writing Plans
> 
> ## Overview
> 
> Write comprehensive implementation plans assuming the engineer has zero context for our codebase and questionable taste. Document everything they need to know: which files to touch for each task, code, testing, docs they might need to check, how to test it. Give them the whole plan as bite-sized tasks. DRY. YAGNI. TDD. Frequent commits.
> 
> Assume they are a skilled developer, but know almost nothing about our toolset or problem domain. Assume they don't know good test design very well.
> 
> **Announce at start:** "I'm using the writing-plans skill to create the implementation plan."
> 
> **Context:** If working in an isolated worktree, it should have been created via the `superpowers:using-git-worktrees` skill at execution time.
> 
> **Save plans to:** `docs/superpowers/plans/YYYY-MM-DD-<feature-name>.md`
> - (User preferences for plan location override this default)
> 
> ## Scope Check
> 
> If the spec covers multiple independent subsystems, it should have been broken into sub-project specs during brainstorming. If it wasn't, suggest breaking this into separate plans — one per subsystem. Each plan should produce working, testable software on its own.
> 
> ## File Structure
> 
> Before defining tasks, map out which files will be created or modified and what each one is responsible for. This is where decomposition decisions get locked in.
> 
> - Design units with clear boundaries and well-defined interfaces. Each file should have one clear responsibility.
> - You reason best about code you can hold in context at once, and your edits are more reliable when files are focused. Prefer smaller, focused files over large ones that do too much.
> - Files that change together should live together. Split by responsibility, not by technical layer.
> - In existing codebases, follow established patterns. If the codebase uses large files, don't unilaterally restructure - but if a file you're modifying has grown unwieldy, including a split in the plan is reasonable.
> 
> This structure informs the task decomposition. Each task should produce self-contained changes that make sense independently.
> 
> ## Task Right-Sizing
> 
> A task is the smallest unit that carries its own test cycle and is worth a
> fresh reviewer's gate. When drawing task boundaries: fold setup,
> configuration, scaffolding, and documentation steps into the task whose
> deliverable needs them; split only where a reviewer could meaningfully
> reject one task while approving its neighbor. Each task ends with an
> independently testable deliverable.
> 
> ## Bite-Sized Task Granularity
> 
> **Each step is one action (2-5 minutes):**
> - "Write the failing test" - step
> - "Run it to make sure it fails" - step
> - "Implement the minimal code to make the test pass" - step
> - "Run the tests and make sure they pass" - step
> - "Commit" - step
> 
> ## Plan Document Header
> 
> **Every plan MUST start with this header:**
> 
> ```markdown
> # [Feature Name] Implementation Plan
> 
> > **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.
> 
> **Goal:** [One sentence describing what this builds]
> 
> **Architecture:** [2-3 sentences about approach]
> 
> **Tech Stack:** [Key technologies/libraries]
> 
> **Spec:** [path to the spec/design doc this plan implements — the plan
> argues from the spec, so the spec travels with it; executors read both]
> 
> ## Global Constraints
> 
> [The spec's project-wide requirements — version floors, dependency limits,
> naming and copy rules, platform requirements — one line each, with exact
> values copied verbatim from the spec. Every task's requirements implicitly
> include this section.]
> 
> ---
> ```
> 
> ## Task Structure
> 
> ````markdown
> ### Task N: [Component Name]
> 
> **Files:**
> - Create: `exact/path/to/file.py`
> - Modify: `exact/path/to/existing.py:123-145`
> - Test: `tests/exact/path/to/test.py`
> 
> **Interfaces:**
> - Consumes: [what this task uses from earlier tasks — exact signatures]
> - Produces: [what later tasks rely on — exact function names, parameter
>   and return types. A task's implementer sees only their own task; this
>   block is how they learn the names and types neighboring tasks use.]
> 
> - [ ] **Step 1: Write the failing test**
> 
> ```python
> def test_specific_behavior():
>     result = function(input)
>     assert result == expected
> ```
> 
> - [ ] **Step 2: Run test to verify it fails**
> 
> Run: `pytest tests/path/test.py::test_name -v`
> Expected: FAIL with "function not defined"
> 
> - [ ] **Step 3: Write minimal implementation**
> 
> ```python
> def function(input):
>     return expected
> ```
> 
> - [ ] **Step 4: Run test to verify it passes**
> 
> Run: `pytest tests/path/test.py::test_name -v`
> Expected: PASS
> 
> - [ ] **Step 5: Commit**
> 
> ```bash
> git add tests/path/test.py src/path/file.py
> git commit -m "feat: add specific feature"
> ```
> ````
> 
> ## No Placeholders
> 
> Every step must contain the actual content an engineer needs. These are **plan failures** — never write them:
> - "TBD", "TODO", "implement later", "fill in details"
> - "Add appropriate error handling" / "add validation" / "handle edge cases"
> - "Write tests for the above" (without actual test code)
> - "Similar to Task N" (repeat the code — the engineer may be reading tasks out of order)
> - Steps that describe what to do without showing how (code blocks required for code steps)
> - References to types, functions, or methods not defined in any task
> 
> ## Self-Review
> 
> After writing the complete plan, look at the spec with fresh eyes and check the plan against it. This is a checklist you run yourself — not a subagent dispatch.
> 
> **1. Spec coverage:** Skim each section/requirement in the spec. Can you point to a task that implements it? List any gaps.
> 
> **2. Placeholder scan:** Search your plan for red flags — any of the patterns from the "No Placeholders" section above. Fix them.
> 
> **3. Type consistency:** Do the types, method signatures, and property names you used in later tasks match what you defined in earlier tasks? A function called `clearLayers()` in Task 3 but `clearFullLayers()` in Task 7 is a bug.
> 
> If you find issues, fix them inline. No need to re-review — just fix and move on. If you find a spec requirement with no task, add the task.
> 
> ## Execution Handoff
> 
> After saving the plan, offer execution choice:
> 
> **"Plan complete and saved to `docs/superpowers/plans/<filename>.md`. Two execution options:**
> 
> **1. Subagent-Driven (recommended)** - I dispatch a fresh subagent per task, review between tasks, fast iteration
> 
> **2. Inline Execution** - Execute tasks in this session using executing-plans, batch execution with checkpoints
> 
> **Which approach?"**
> 
> **If Subagent-Driven chosen:**
> - **REQUIRED SUB-SKILL:** Use superpowers:subagent-driven-development
> - Fresh subagent per task + two-stage review
> 
> **If Inline Execution chosen:**
> - **REQUIRED SUB-SKILL:** Use superpowers:executing-plans
> - Batch execution with checkpoints for review
> 
> 
> Base directory for this skill: /home/me/.config/opencode/skills/writing-plans
> Relative paths in this skill (e.g., scripts/, references/) are relative to this base directory.
> 
> just write the plan
