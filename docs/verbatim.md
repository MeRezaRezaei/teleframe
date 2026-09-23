# Verbatim — user request (2026-09-22, inspection cycle)

Source: user message to the multi-parallel-nested-subagent-goal-driven-development
conductor. Spelling fixes only, never paraphrased.

> currently a agnet is workin ghere to making things and i need another agent
> to do double check test things a read only way that does not make the other
> one intrupted but since this project is big we need a senior tester agent to
> make a full test report and stores it in project and just make yourself a new
> git work tree and store this verbatim there and start the full inspection
> test to find out wakness of the porject
---

## User request #2 (2026-09-22, fix cycle)

> very good now just use the verbatim you just made and fix them all

The "verbatim you just made" = the full senior test report
`docs/test-reports/2026-09-22-senior-inspection.md` (43 findings W-01..W-43)
produced by the read-only inspection cycle — that report, plus this sentence,
is the requirement for the fix cycle. NOTE: findings that concern the other
agent's WIP-only code (absent from this HEAD checkout) are fixed as patch
files, never by touching the main tree.

---

## User directive (2026-09-22, fix cycle — rate-limit note)

> the 429 is resolved just do full power. in fact store to verbatim to know
> the 429 is upstream porblem not yours you must alsways do full power

Meaning: the 429/500/admission errors seen during dispatch are UPSTREAM
provider problems, NOT an instruction to throttle. The orchestrator MUST
always dispatch at full power (all independent agents in one parallel burst),
and re-dispatch failed dispatches immediately. This directive is part of the
verbatim (fix cycle).
