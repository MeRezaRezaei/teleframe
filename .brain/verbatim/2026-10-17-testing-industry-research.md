# Verbatim — 2026-10-17 — "learn from the skill, research industry-level testing"

Captured at the operator's instruction, unedited, on the same session that fixed the
Testing Discipline and added the `ArrayRedis` differential lane.

---

## The operator's words

> one sentance

(in response to a status report — a correction of *form*, not of substance: report one
sentence, then keep working. Findings, not questions.)

> the thing i need you to do is learning from it and researching for it fixes can be
> done after that make sure you know all industry level details on how to do tests and
> your research is done and stored in brain i fixed the brian skill too

---

## What this instructs, extracted from the words above

1. **Learning from the brain skill is part of the deliverable**, not preamble. The router
   was pasted into the session and the operator states they repaired it.
2. **Research the industry-level detail on how to do tests.** Not "look up testing
   advice" — *all* industry-level detail, i.e. enough to be genuinely expert.
3. **Fixes come AFTER research.** Explicit ordering constraint: this wave produces
   knowledge, not patches.
4. **The research must be stored in brain.** Not summarized in chat, not left in the
   transcript — written into `.brain/` so a future session can re-read it.
5. **The prior correction stands.** Tests taking long time while repeating work are not
   tests that let progress advance. Speed is the symptom; the discipline is the subject.

## What the operator's words do NOT say

- No instruction to fix any specific defect in this wave.
- No instruction to run the full suite.
- No scope limit on the research beyond "industry level details on how to do tests".

## Consequence for the stop condition

This wave ends when the testing corpus in `.brain/evidence/` is complete enough to be
re-read, and `docs/standards/testing-method.md` carries the governing rules. Fixes are a
*later* wave, which is why `## 12. Ordering, revised by the findings` names five fixes and
this session performs none of them.