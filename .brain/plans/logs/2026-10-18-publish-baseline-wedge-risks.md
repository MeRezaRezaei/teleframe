# Risks — 2026-10-18 — the publish-baseline wedge (goal 46.82)

## A window was a cost control pretending to be a correctness bound — is the fallback still one?
Raised 50 → 200 in the fallback. The fallback is now the *fallback*, and the primary
path is unbounded, so the cliff is moved rather than removed on that path. **If the
declared candidate ever stops matching** (a rewritten public history, a message
edited by hand) the job falls back to a 200-window search and can wedge again at 200
commits. Accepted deliberately: the search exists to catch the case where the
message lies, and 200 is two orders of magnitude more headroom than it ever had.
**Re-check on the first wedge after this one, not before.**

## A gate that trusts a commit message
The declared sha comes from text on the public branch. Mitigated by content
verification — the candidate is accepted only when the gate's own blob comparison
passes — and the FORGED and TAMPER cases assert both halves. Residual risk is
bounded: a forged message can only cost work, never pass.

## The mode-drift note is still an open exporter defect
`mode drift: 6 paths` — `bin/export-public-repo.sh` writes files with
`git show HEAD:<path>`, which carries content and not the executable bit, so six
executable scripts are exported 0644. Reported, not fatal, by design. **Not fixed
here.** It is a real defect in the exporter and it is recorded as one.

## The mirror being green says nothing about the code being right
`publish-public` succeeded and GitHub CI woke up. `verify-php` — the full suite —
was still running when this was written. **The three-day blackout being over is a
statement about the pipeline, not about the 55 commits behind it.** Those are
verified by the run that follows, and by nothing else.

## Two goal texts are gone and are not coming back
Recorded in 46.83. The risk here is that a later round treats the archive as
complete. Mitigation: the loss is written down with the recoverable prefix and the
reason recovery is impossible, so it is a fact rather than an omission.

## A hypothesis this session formed and the measurement refuted
*"LANE_SIGNATURES will delete the operator's prose."* The measurement said **0 drops
out of 2550 entries**, against **1129** naive-substring hits (383 for the seven
recorded names). If that measurement had not been run, the next round would
plausibly have built a destructive sweep on it. Recorded in 46.83 step 6 so the
sweep is never built, and now measured by a gate rather than by hand.

## And a number of mine that did not reproduce
The first hand-written probe reported **399** naive hits. The gate measures **383**
for the same seven names and **1129** for all 43, and no subset of up to four
signatures unions to 399. The figure was checked, found unreproducible, and
**corrected in place** rather than carried forward — which is the whole point of the
rule this repository wrote about committed numbers describing trees that were never
committed. A hand probe is exactly the kind of measurement that drifts.
