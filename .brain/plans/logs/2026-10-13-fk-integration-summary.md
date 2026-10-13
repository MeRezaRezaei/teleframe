# PLAN LOG — SUMMARY: Requirements 4 & 5

**Plan:** `.brain/plans/2026-10-13-fk-integration-and-hard-failure.md`
**Companion logs:** `…-changelog.md` · `…-risks.md` · `…-considerations.md`

## What this plan is

Close the operator's V2 obligations 4 and 5:

> **4** — *"the database is fully FK-integrated"*
> **5** — *"if a foreign key fails it hits things all"*

## How the plan was produced

Four **read-only** lanes dispatched in parallel, then their results cross-checked against
each other before a single line of the plan was written:

| lane | produced | cross-check |
|---|---|---|
| MEASUREMENT | anti-rot gate verdict, `MirrorRelationPlan::counts()`, graph headline numbers, the plan class's real API | — |
| PATTERN | migration inventory, template helper signatures, both dial pins | — |
| PROOF | verbatim 1452 assertions + control halves, harness methods, CI job identity | — |
| CONTEXT | decision record, tree state, residue status, the operator's two binding rules | — |

**Every figure in the plan came from a command a lane ran**, and each carries that command
inline. Per **D-010** (*"a hand-fixed instance is evidence the sweep was INCOMPLETE"*) and
**D-013** (*"a commit message is not evidence"*), no number was carried forward from the
prior plan or from prose.

## The finding that reshaped the plan

The brief this plan replaces said: *"171 soft links remain, one family down, nine to go."*

**That is false against HEAD.** Measured twice by different means:

- `EveryFkableRelationHasAConstraintTest` → **exit 0, GREEN**, 4 tests / 26 assertions.
- `MirrorRelationPlan::unconstrained()` → **0**.
- The graph's own counter, *"single-parent relations FK-able but carrying NO constraint"* → **0**.

And **all twelve family migrations exist on disk** — `2026_10_04_000800` through
`000900`, plus the tenant sweep `000700`, plus `001200` which drops the false siblings.

So the plan is not "dispatch nine families". Dispatching them would have duplicated shipped
migrations. The plan is the six residual items, ranked by blast radius.

## What was actually found open

| # | finding | severity |
|---|---|---|
| T1 | `CURATED_DIAL_COUNT = 60` asserted **exactly** against a measured **61** — a red gate on a clean tree | highest |
| T2 | generated graph stamped `7a06e62b`, HEAD is `14c7c370`, two commits touched migrations since | red gate (D-012 rule 1) |
| T3 | 4 of 11 families have no dedicated MySQL FK proof — the obligation-5 gap | the substance |
| T4 | 8 polymorphic + 1 sibling relations unconstrained; 71 tables carry a polymorphic pair | declared |
| T5 | 1 `tf_*` table has no FOREIGN KEY at all | needs naming |
| T6 | `db-tracks.yml` cites `.gitlab-ci.yml:585-717`, a job that does not exist | doc rot |

## What this plan costs

Five tasks. Two are one-line pin moves and a generator run. One is a naming task with **no
migration in it**. One writes four test files that cannot be proven locally. One fixes a
citation and waits on CI.

## What the plan refuses

Stale instructions are named and refused rather than executed: nine families, the `tf_peers`
registry (D-021), any primary-key change to fit a constraint (operator's own rule), a local
MySQL run, a local full-suite run, and a graph regeneration in a dirty tree (D-012).

## Honest limits of this plan

- **T4's 8 polymorphic and 1 sibling relations are NOT resolved.** They are named. Whether
  any can be constrained without a key change is a judgement this plan deliberately refuses
  to pre-make, because the operator's rule says to flag rather than migrate.
- **T3's four MySQL proofs are written but unproven locally.** They prove themselves in CI
  or they prove nothing. The plan says so rather than implying otherwise.
- **The relation count of 207 was produced by a lane's own bootstrap script**, not by a
  shipped generator. It agrees with the graph on `unconstrained = 0` and `soft = 0`, but the
  figure itself should be re-derived before it is quoted anywhere durable.
---

## ADDENDUM 2026-10-13 — CI independently confirmed T1 and T2, and corrected a step in this plan

After this plan was handed off, the restored CI ran for the first time and went red on the
published tree. Two of the three failures are **exactly T1 and T2**, derived here by reading
`file:line` and never executed:

```
2) MySqlDialPortabilityTest::test_curated_dial_count_is_pinned
   curated dial count drifted from 60 files
   Failed asserting that actual size 61 matches expected size 60.

3) RelationGraphIsCurrentTest::test_the_generated_graph_is_byte_identical_to_a_fresh_run
   STALE: docs/schema/mirror-relation-graph.md does not match the executed schema.
```

That is the plan's method paying off: figures carried `file:line` and a reproduction command,
and CI reproduced them without ever being told.

**T1 and T2 are now fixed** (both pins moved in one commit; graph regenerated), and a third
failure neither plan predicted was fixed too — see the G1 plan's D-5, which was the same
`FidelityAuditIsCurrentTest` file degrading to a null.

### The step this plan got WRONG, and the correction

Task 1 Step 3 originally read *"the stamp must be HEAD… if it is not HEAD, stop and report."*

**That was factually wrong.** `bin/generate-relation-graph.php:606-608` stamps the **last
commit touching `src/Laravel/Migrations/`**, not HEAD, and its docblock at `:587-604` explains
why: the gate byte-compares the document against a fresh run, so a HEAD-derived stamp would
move on every unrelated commit and the gate would fire constantly.

An agent obeying the instruction literally would have **refused the task the plan exists to
perform.** The step has been corrected in place rather than left as a trap for the next agent,
and the correction is recorded here so the miss is visible rather than quietly fixed.

**The generalisable form:** a plan step that names a *precondition* must have had that
precondition **measured**, not inferred from the file's own header. This one came from reading
a stamp comment — and a stamp comment describes what it was, not what it must be.
