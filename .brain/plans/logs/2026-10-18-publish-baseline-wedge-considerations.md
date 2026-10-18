# Considerations — 2026-10-18 — the publish-baseline wedge (goal 46.82)

## The failure had no red anywhere a human reads
This is the part worth carrying forward. The gate did not fail loudly — it failed
*absently*. Nothing was pushed, so no GitHub run existed, so no red appeared, so
"nothing to do" and "everything verified" looked identical from the terminal. The
project's own rule already says the absence of a run is not a pass; what happened
here is that the rule had no mechanism to notice the absence either. A gate that
only reports when it runs cannot report on not running.

## "CI will catch it" was false for 55 commits
Stated in `AGENTS.md` as the reason the full suite must never be run locally. For
three days that sentence pointed at nothing. It is the load-bearing premise of the
repo's whole testing strategy, and it was resting on a job that had silently stopped
answering. Worth remembering when a gate's failure mode is *absence*.

## Same defect class, twice, and the second fix was the wrong shape
At 40 commits the answer was a bigger number. At 55 the answer was a different
source of truth. The first fix was locally reasonable and globally wrong: it treated
the symptom (distance) rather than the cause (a bounded search answering an
unbounded question). The tell is a fix that has to be repeated — if a gate needs its
window widened again, it was never the window.

## Keeping the FATAL is the whole discipline
It would have been much easier to relax the comparison — compare against HEAD, strip
the difference, publish. That converts a mirror into an eraser, which is precisely
what the file's own header says this job must not become. The fix had to make the
gate **more capable of telling stale from tampered**, never more willing to ignore
the difference.

## The honest cost of "it was only six commits"
It was six commits and three days of total darkness, in the one job that every other
verification in this project routes through. Distance is a bad proxy for severity;
reach is the right one.

## What I did not do, on purpose
No subagents were dispatched for this goal. The load-bearing change was one awk
block with a measurement in hand, and the honest gate needed the same author as the
gate to be trustworthy. Fanning out a two-line fix would have spent lanes to confirm
something the reproduction script already proved, and added merge risk to a CI config
where a mistake is invisible until a pipeline is red.
