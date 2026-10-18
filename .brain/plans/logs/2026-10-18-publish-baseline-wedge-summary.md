# Plan summary — 2026-10-18 — the publish-baseline wedge (goal 46.82)

## The mission
Finish goal 46.81, whose step 7 required pushing `origin main`. Pushing to `origin`
IS the mirror trigger, so the mirror ran — and failed. GitLab pipeline 2350, job
12358, exit 1, `FATAL — the PUBLIC branch has moved`. Nothing was published, so
GitHub received no commit and **every CI gate in the project went dark**. The last
GitHub run of any kind was 2026-10-15T15:54:19Z and it FAILED.

## The finding
`publish-public` answers "which private commit produced this public tree?" with a
newest-first search over a **hardcoded 50-commit window**. The window is a cost
control, and it makes the answer to an unbounded question **expire**. Measured:
the live public tip is an unedited publish of `fb114972`, **55 commits back**; the
search resolves at candidate **#56**. No candidate matched, the job fell back to
comparing the stale public tip against private HEAD, called 168 unmodified older
blobs "content drift", and refused.

This file was already bitten by the same defect at 40 commits and the window was
raised to 50 rather than the defect removed. It was bitten again at 55.

## The decision
Do not raise the number again. Read the answer from where it was always written —
every publish commit names the private commit it was produced from — and treat that
name as a **candidate**, accepted only when the gate's own blob comparison passes
against it. Move the logic out of the YAML into `bin/resolve-publish-baseline.sh`
so the job and the gate call one implementation and cannot drift.

## The shape of the proof
A fix that makes a gate pass has proved nothing. `bin/verify-publish-baseline.sh`
builds three fixtures from the LIVE public branch and asserts GREEN (resolves via
`declared`), FORGED (a message naming a sha we never had still resolves, via
`search`) and TAMPER (one edited published blob is **rejected at the declared sha**,
the search exhausts, exit 1).
