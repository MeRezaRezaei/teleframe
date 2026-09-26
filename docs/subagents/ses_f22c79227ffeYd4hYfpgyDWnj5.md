# Subagent report `ses_f22c79227ffeYd4hYfpgyDWnj5`

- agent: `explore`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f22c805ceffeqAY2PMv5AUfNoI`
- title: Verify harness spawn claims in SKILL.md (@explore subagent)
- started: 2026-09-26T10:17:38Z
- messages: 20
- tokens in/out/reasoning: 69143/7478/1806

---

Investigation complete. Nothing was modified — all operations were reads plus `diff`/`grep`/`ls`.

## Key structural fact

The master skill exists in **two byte-identical trees** (`diff -rq` exit 0, no output):
- `/home/me/.agents/skills/multi-parallel-nested-subagent-goal-driven-development/` (107559 B)
- `/home/me/.config/opencode/skills/multi-parallel-nested-subagent-goal-driven-development/` (107559 B)

Every citation below holds in both. `nested-subagents/SKILL.md` is also byte-identical in `.agents/` and `.config/opencode/`.

---

## Runtime ground truth (the live config, 2026-09-26 08:22)

`/home/me/.config/opencode/opencode.json`

```
16:    "explore": {
17:      "mode": "subagent",
19:      "description": "Read-only recon/analysis subagent: search, read, report. Spawnable and nestable.",
22:    "general": {
23:      "mode": "subagent",
25:      "description": "General execution subagent: one deliverable, its own file slice, its own verification command.",
116:  "subagent_depth": 10,
133:  "permission": {
134:    "*": "allow",
135:    "task": "allow"
```

- `build` (L4), `plan` (L8), `goal` (L12) have **no `mode`** → primary.
- `explore.md` and `general.md` **do not exist** in `/home/me/.config/opencode/agents/` (156 `.md` files there, all 156 carry `mode: subagent`; e.g. `accessibility-auditor.md:4`). The two dispatchable types are declared **inline in the JSON only**.
- `subagent_depth` is a real schema key: `/home/me/Documents/projects/mem/.opencode/node_modules/@opencode-ai/sdk/dist/v2/gen/types.gen.d.ts:1566: subagent_depth?: number;`

---

## (a) What tool spawns sub-agents

**The `task` tool.** Authoritative statement — `references/harness-ground-truth.md:8-10`:

> `- **The spawn tool is `task`**, and it is currently permitted to the agents that carry it. There is no `Task` tool (Claude Code spelling) and no hook enforcement of any kind.`

Corroborated in master `SKILL.md:174-177`:
> `the app's own native subagent mechanism (the `task`/subagent tool, including its in-app background flag, `run_in_background`-style semantics; in codeg the agent-control tools are `delegate_to_agent` / `get_delegation_status` / `cancel_delegation` / `resume_delegation``

**But `Task` (Claude Code spelling) survives in files that were NOT corrected:**
- `/home/me/.config/opencode/skills/agent-orchestration/SKILL.md:81` — ``**Key decisions:** 3-8 specialists, parallelize independent agents, use Task tool (star) for simple work, Agent Teams (mesh) for cross-cutting concerns.``
- `agent-orchestration/SKILL.md:124` — `| Topology | Task tool (star) for simple; Agent Teams (mesh) for complex |`
- `agent-orchestration/SKILL.md:136` — `- Using Agent Teams for simple sequential work (use Task tool)`
- `nested-subagents/SKILL.md:3` — `description: Spawn nested sub-agents (agents that spawn sub-agents, up to depth=5) via Claude Code's native Task tool — for context-managed deep delegation`
- `nested-subagents/SKILL.md:5` — `allowed-tools: Task TodoWrite Read Grep Glob Bash`
- `nested-subagents/SKILL.md:42-47` — the whole `Task({ subagent_type: "nested-coordinator", ...})` invocation block; also L52, L56 (`post-task` hook → AgentDB), L60-66 (depth-budget table naming "Anthropic API 5 levels" / Ruflo 4 / `CLAUDE_FLOW_STRICT_NESTING`)

`nested-subagents/SKILL.md` **does** carry a correction banner at L12-25 (quoted in full under (c) below), but the entire body below the banner still instructs the inert mechanics — it flags rather than removes.

Also note `SKILL.md:1114` still says ``Every `Task` dispatch in that single message runs concurrently`` (capital `Task`, in the Phase-3 numbered rules, uncorrected).

---

## (b) What is stated as dispatchable

`references/harness-ground-truth.md:11-17` (the current, dated rule):

> `- **The dispatchable subagent types are exactly those declared with`
> `  `mode: subagent` in the config.** On 2026-09-26 those are `explore``
> `  (read-only recon) and `general` (one deliverable, own file slice, own`
> `  verification command). `build`, `plan` and `goal` are PRIMARY agents with no`
> `  `mode: subagent` — they are not dispatchable subagent types. If a type is not
> `  declared `mode: subagent`, do not dispatch to it; re-read the config instead
> `  of assuming.`

This matches the live config exactly. The gate that enforces it — `SKILL.md:919-920`:

> `must be reachable AND a dispatchable `mode: subagent` type must exist (see`
> `"Harness ground truth"). **A missing spawn path is a DEFECT to report, never an`

And the postmortem of the *old* claim — `references/orchestration-analysis.md:67-71`:

> `2. **No dispatchable agent type existed** — the `agent` block declared only`
> `   `build`, `plan`, `goal`, all *primary* (no `mode: subagent`), so there was`
> `   nothing to dispatch *to*. `command.review` even pointed at an undeclared`
> `   `explore`, and this skill's own note that "`general` spawned `explore`" came`
> `   from a different harness and was never true here.`
>
> `**Fixed:** `permission.task` is now `allow`, and `explore` + `general` are`
> `declared as `mode: subagent` types. Gate **W3** reads the live config and fails if`
> `the spawn path is ever closed again or the dispatchable types disappear.`

⚠️ **The W3 gate does not exist on disk.** Grep for `W3` across the whole skill tree returns only those three lines in `orchestration-analysis.md` (L19, L78) and nothing in `scripts/publish.sh` (4297 B, the only script). It is a described gate, not a running one.

Other `spawnable` mentions (none of them the "types with the `task` tool" formula):
- `SKILL.md:1043` — ``> `sub-agents` — loaded at step 4, when sizing tasks, to know which spawnable types exist at all.``
- `references/component-registry.md:18` — `| 7 | Phase 2/3 — which spawnable agent types exist | `sub-agents` | ...`
- `references/component-registry.md:57` — `| 8 | `sub-agents` | Phase 2/3 — defining the spawnable agent types |`
- `references/agency-roster.md:15` — ``(156 files — FIXED 2026-09-24: all 156 global copies switched to `mode: subagent`, matching the integration's own `integrations/opencode/agents/*` source files).`` — **verified true**: all 156 files in `/home/me/.config/opencode/agents/` carry `mode: subagent`.

---

## (c) The stated depth cap — both numbers exist, ≤5 declared binding

`references/harness-ground-truth.md:18-23` — the only file that mentions `subagent_depth`:

> `- **Depth: the config's `subagent_depth` is 10; this SKILL's cap is ≤ 5, and`
> `  the SKILL's cap is the binding one.** The config number is a hard mechanical
> `  ceiling the harness would allow; 5 is the skill's own discipline (context
> `  budget, collision containment, merge order). Never treat 10 as licence to
> `  nest deeper — the ≤ 5 discipline governs, and a depth-6 tree is a violation
> `  of this skill even though the harness would permit it.`

Matches live config: `"subagent_depth": 10` at `opencode.json:116`. **Answer: both — 10 mechanical, 5 binding, 5 explicitly wins.**

Residual `≤ 5` claims that do not carry the 10-vs-5 distinction:
- `SKILL.md:163` — ``own sub-agents (depth ≤ 5, via the MANDATORY nesting contract in its dispatch …``
- `SKILL.md:1112` — ``into every dispatch prompt (depth ≤ 5).``
- `SKILL.md:1125` — ``decompose and spawn its own sub-agents (depth ≤ 5), does collision analysis``
- `references/component-registry.md` row 9 — `depth ≤ 5, only spawn-capable agents spawn, structured summaries (enforced here by the MANDATORY nesting contract)`
- `references/skill-stack.md:32` — `depth ≤ 5, only agents holding the spawn tool may spawn, …`

⚠️ `references/nesting-contract.md:30-32` — inside the **mandatory verbatim block copied into every dispatch** — still says:
> `>   budget, collision containment, merge order). Nesting is for context isolation`  

(actual text): 
> `>   same message, one dispatch per child). Pieces that collide →`
> `> - **Depth budget:** as deep as the job needs and no deeper … depth 4–5 only for very large missions. Cap total`
> `>   depth at 5 (the harness instruction cap). Nesting is for context isolation`
> `>   + collision-free parallelism, never for cleanliness.`

**`(the harness instruction cap)` is now false** — the harness instruction cap is 10, and 5 is the skill's own discipline. The wording inverts the harness-ground-truth position inside the block that gets copied most often.

---

## Is "spawnable = types with the `task` tool, depth ≤ 5" still present?

**Partially removed, partially surviving — and it survives in the most-read place.**

**REMOVED from the master SKILL.md body** — `SKILL.md:307-313` is now a 7-line *pointer stub*, no longer the content itself:

```
307: ### Harness ground truth (re-verified 2026-09-26)
308:
309: Which agent types are actually dispatchable in THIS harness, the depth
310: discipline, and why an old empirical claim is unverified — a dated snapshot
311: that goes stale, so it lives in
312: [references/harness-ground-truth.md](references/harness-ground-truth.md). Read
313: it before relying on any note about spawning.
```

**STILL PRESENT — the old formula, verbatim, at `references/skill-stack.md:32`:**

> `| 9 | Phase 3 — every dispatch prompt | `nested-subagents` | depth ≤ 5, only agents holding the spawn tool may spawn, structured summaries only. NOTE (2026-09-23): that skill's `nested-coordinator`/hooks/AgentDB mechanics are Claude-Code-specific; in THIS harness depth is enforced by the NESTING CONTRACT inside every dispatch prompt (see the master skill's "The nesting contract"), and spawnable types are the ones with the `task` tool (verified empirically: `general` spawned `explore`) |`

This is the exact surviving claim: *spawnable = types with the `task` tool, depth ≤ 5*, plus the discredited `general`→`explore` empirical note. `harness-ground-truth.md:24-32` explicitly declares that note to be from a different harness.

**ALSO STILL PRESENT — the same empirical note inline in the master SKILL.md narrative, `SKILL.md:277-279`:**
> `   level — "the tool only does sub agents". Empirically verified 2026-09-23: a`
> `   spawned `general` agent HAS the `task` tool and successfully spawned an`
> `   `explore` child (`nested-child-ok`) — the harness allows nesting. The flaw was`

**AND — worst placement, inside the mandatory nesting block, `references/nesting-contract.md:8-11`:**
> `> **Nesting (you have the spawn tool — use it when the shape demands).**`
> `> You may decompose your task and spawn your own sub-agents — in THIS harness`
> `> that works, verified empirically (a general agent spawned an explore child,`
> `> 2026-09-23). Do it when the mission analysis shows it:`

`harness-ground-truth.md:30-32` calls this out: *"Treat any prior empirical claim as unverified until you have re-verified it against the live config in THIS harness"*.

**DANGLING CROSS-REFERENCE** — `references/nesting-contract.md:51-54` points at a subsection that is **not in that file** (the file ends at 54; no Harness ground truth section follows):
> `> **Read first:** the "Harness ground truth" subsection immediately below`
> `> states which agent types are actually dispatchable and which depth cap`
> `> actually binds. It overrides any empirical note above that was recorded in a`
> `> different harness.`

---

## Files containing a "Harness ground truth" heading

| File:line | Kind |
|---|---|
| `…/multi-parallel-nested-subagent-goal-driven-development/SKILL.md:307` | `### Harness ground truth (re-verified 2026-09-26)` — **stub/pointer only**, 7 lines, no facts |
| `…/references/harness-ground-truth.md:3` | `### Harness ground truth (re-verified 2026-09-26) — the authority over any historical claim` — **the real content** (L1-32) |

(Both doubled under `/home/me/.config/opencode/skills/…`.) Two other files *reference* the heading by name but do not contain it: `/home/me/.agents/skills/nested-subagents/SKILL.md:21` and `…/references/nesting-contract.md:51`.

**Full text of `references/harness-ground-truth.md` (32 lines, complete):**

```
1: Read this when you are about to dispatch and need to know which agent types are actually dispatchable in THIS harness, or before relying on any empirical note about spawning — a dated snapshot (re-verified 2026-09-26) that goes stale and must therefore not sit inline in the master file.
2:
3: ### Harness ground truth (re-verified 2026-09-26) — the authority over any historical claim
4:
5: Read this before relying on any empirical note about spawning. Stated facts
6: about THIS harness, checked against the live `opencode.json` on 2026-09-26:
7:
8: - **The spawn tool is `task`**, and it is currently permitted to the agents
9:   that carry it. There is no `Task` tool (Claude Code spelling) and no hook
10:   enforcement of any kind.
11: - **The dispatchable subagent types are exactly those declared with
12:   `mode: subagent` in the config.** On 2026-09-26 those are `explore`
13:   (read-only recon) and `general` (one deliverable, own file slice, own
14:   verification command). `build`, `plan` and `goal` are PRIMARY agents with no
15:   `mode: subagent` — they are not dispatchable subagent types. If a type is not
16:   declared `mode: subagent`, do not dispatch to it; re-read the config instead
17:   of assuming.
18: - **Depth: the config's `subagent_depth` is 10; this SKILL's cap is ≤ 5, and
19:   the SKILL's cap is the binding one.** The config number is a hard mechanical
20:   ceiling the harness would allow; 5 is the skill's own discipline (context
21:   budget, collision containment, merge order). Never treat 10 as licence to
22:   nest deeper — the ≤ 5 discipline governs, and a depth-6 tree is a violation
23:   of this skill even though the harness would permit it.
24: - **The historical "a general agent spawned an explore child" note was
25:   observed in a DIFFERENT harness (Claude Code), not in this config.** At the
26:   time it was written (2026-09-23) the live `opencode.json` `agent` block
27:   declared only `build`, `plan` and `goal` — all primary — and neither `general`
28:   nor `explore` existed. They are dispatchable now only because they were
29:   later declared with `mode: subagent`. Treat any prior empirical claim as
30:   unverified until you have re-verified it against the live config in THIS
31:   harness; a claim that reality contradicts leaves the agent unable to reason
32:   and is worse than no claim at all.
```

---

## Independent corroboration inside the working directory

`/home/me/Documents/projects/mem/docs/w1-audit.md:59-61` (mtime 12:12 today) already logs this exact contradiction between two Nowledge Mem claims:
> `  1. harness claims: "spawnable = `task` types, depth ≤5 — false, removed"`
> `     vs "spawn tool = `task`, dispatchable = `mode: subagent`, depth 10" — same`
> `     second, opposite status, same claims.`

Its verdict at `w1-audit.md:65`: `**Safest action everywhere: `keep_both_linked`. `dismiss` is unsafe on every pattern found.**`

`/home/me/Documents/projects/mem/docs/ledger.md:21` records the spawn probe as live-and-working: `| 5 | Spawn path | `codeg-mcp_delegate_to_agent` + `task` | OK — delegation returned task `a198b6a7-12d2-40b2-9fa3-9783e8fe087f` (probe) |`

---

## Bottom line

1. **(a)** `task`. The `Task` spelling is dead only in the master skill's ground-truth section; it is still the operative instruction in `agent-orchestration/SKILL.md` (3 places), `nested-subagents/SKILL.md` (body + `allowed-tools` frontmatter), and `SKILL.md:1114`.
2. **(b)** `mode: subagent` in the live config = `explore` and `general`, both declared JSON-inline (no `.md` files). `build`/`plan`/`goal` are primary, not dispatchable. **Stated correctly in `harness-ground-truth.md:11-17` and `SKILL.md:919`.** The `W3` gate that supposedly enforces it does not exist in any script.
3. **(c)** Both, 10 vs 5, with **5 explicitly binding** — `harness-ground-truth.md:18-23`. No other file states the 10.
4. **The old formula is NOT fully removed.** It survives at `references/skill-stack.md:32` in the exact form "spawnable types are the ones with the `task` tool … depth ≤ 5", plus the discredited `general`→`explore` note at `SKILL.md:278`, `nesting-contract.md:9-11`, and `skill-stack.md:32`. `nesting-contract.md:31` additionally still calls 5 "the harness instruction cap", which inverts the 10-vs-5 finding — and that block is copied verbatim into every dispatch prompt. `nesting-contract.md:51` points at a "Harness ground truth" subsection that is not in the file.
