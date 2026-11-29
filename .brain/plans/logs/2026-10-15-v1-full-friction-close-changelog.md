# PLAN LOG — CHANGELOG: Version One full friction close

**Plan:** `.brain/plans/2026-10-15-v1-full-friction-close-worktree.md`
**Companion logs:** `…-summary.md` · `…-risks.md` · `…-considerations.md`

Chronological record of decisions taken while producing this plan.

## Rung VERBATIM

- Captured the operator's two sentences byte-identical at
  `.brain/verbatim/2026-10-15-v1-what-i-asked-for-version-one.md` (stored_bytes 555, digest
  `43090c47fb14`); added the pointer block and INDEX row to `.brain/verbatim.md`; bumped the history
  count to "17 days · 1616 entries". Verified 3 legs (pointer → copy → index row) before moving on.
- Re-read the *prior* V1 verbatim rather than only the new one, because the new sentence names a
  thing ("version one") that only the older archive defines. Cross-checked against
  `.brain/verbatim-goals.md:1332` (the V1 table) and `:4822` (the 2026-10-12 re-score).

## Rung MISSION / GOAL

- Registered `v1-full-l0` in `.brain/agent-registry.md` before any other work (LAW 11).
- Set the goal with every budget field explicitly filled (LAW 16): blank is not infinite.

## Rung PLAN

- Wrote the work tree at `.brain/plans/2026-10-15-v1-full-friction-close-worktree.md` with **eight
  nodes and explicit cross-lane NOT-lists**, because six capability audits share a tree and shared
  files are where parallel lanes collide. Collision analysis is written down, not assumed.
- Chose **measure/fix split across waves**: wave 1 = six read-only audit lanes + two fix lanes whose
  scope was already decided by prior plans (S1, RoadRunner); wave 2 = one fix lane per friction
  ranked by wave 1. Reason: a lane that both measures and repairs cannot tell you which change fixed
  what, and its score becomes self-graded.
- Declared `v15-audit` top priority on the strength of the recorded security finding
  (`allowed_types` claim bypass, V1.5, score 74) — the only friction in the brief that is a
  correctness/security question rather than a completeness question.
- Wrote the four plan logs at rung PLAN **before** dispatch, so a crash mid-wave leaves the
  reasoning on disk (this turned out to be load-bearing — see below).

## Rung EXECUTION (this is where the plan met the world)

- Dispatched all eight lanes in **one message** (LAW 1, parallel-shaped work goes out as siblings).
- **The environment, not the plan, became the dominant event.** Repeated upstream `400`/`503`
  failures on the parent turn cancelled every child; children then reported `child_rejected`.
  Recorded response, per LAW 12 (external failure is a pause, never a finish):
  1. `resume_delegation` on every task id — 8/8 accepted and reported `running`;
  2. next sweep showed 1 resumed, 1 `canceled: parent canceled`, 6 `child_rejected` — and
     `resume_delegation` correctly **refuses** a terminal failure, so those 6 were re-dispatched
     fresh with self-contained prompts;
  3. one `v14-audit` resumed on the first sweep and failed on the second, so it too was re-dispatched.
- **Self-contained re-dispatch prompts became mandatory.** A resumed task keeps its context; a
  re-dispatched one starts cold and cannot see this chat — so each fresh prompt re-states the fence,
  the evidence path, the verification command list and the "never the full suite" rule in full.
  Shorter prompts that leaned on "see earlier" would have produced lanes with no fence.
- Kept parent turns deliberately small (one short tool call each) after observing that large outputs
  correlated with the `400`s.
- A mid-flight tool batch of 8 parallel `resume_delegation` calls aborted; splitting into 1-then-3-then-4
  calls succeeded. Recorded as a batching constraint, not a lane failure.

## Rung VERIFY (pending at the time of writing)

- Fan-in: collect all eight evidence files, re-derive honest scores + ranked frictions, dispatch
  wave 2 fix lanes, then an **independent** verify lane that reads the tree and the evidence files
  (never the orchestrator's summary — the judge is not the executor).
