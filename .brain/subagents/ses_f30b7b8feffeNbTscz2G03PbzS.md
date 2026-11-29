# Subagent report `ses_f30b7b8feffeNbTscz2G03PbzS`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f30b7ff56fferoo1DwLDYbl4Pw`
- title: Spawn depth-3 grandchild (@general subagent)
- started: 2026-09-23T17:20:15Z
- messages: 3
- tokens in/out/reasoning: 833/673/0

---

```
104:  own sub-agents (depth ≤ 5, via the MANDATORY nesting contract in its
171:| `nested-subagents` | **Sub-agent spawning sub-agents**: depth ≤ 5, only agents with the spawn tool may spawn, structured summaries only — NOTE (2026-09-23): that skill's `nested-coordinator`/hooks/AgentDB mechanics are Claude-Code-specific; in THIS harness depth is enforced by the NESTING CONTRACT inside every dispatch prompt (see "The nesting contract" section), and spawnable types are the ones with the `task` tool (verified empirically: `general` spawned `explore`) |
179:## The nesting contract — why the swarm was flat, and how it nests for real (user rule 2026-09-23)
190:   dispatch prompts carried NO nesting contract — so children had the spawn
206:### The nesting contract — mandatory block in EVERY dispatch prompt
213:> that works, verified empirically (a general agent spawned an explore child,
227:>   depth at 5 (the harness instruction cap). Nesting is for context isolation
229:> - **Same message = parallel:** every child you spawn in ONE message runs
231:> - **Every leaf is a precision gate:** each child carries its own
405:   (the subagent will decompose further — it carries the nesting contract).
413:2. **Delegate everything; nest via the MANDATORY nesting contract.** EVERY
604:  nesting contract (may spawn, collision analysis first, siblings in one
693:- ❌ Dispatching subagents WITHOUT the mandatory nesting contract block — the
```
gc-exit=0
GC-DEPTH=3
