# PLAN LOG — CONSIDERATIONS: Version One full friction close

**Plan:** `.brain/plans/2026-10-15-v1-full-friction-close-worktree.md`
**Companion logs:** `…-summary.md` · `…-changelog.md` · `…-risks.md`

Judgment calls that did not become risks, but would look wrong later without their reason recorded.

## C1 — Why six *separate* audits instead of one good agent reading everything

Capability boundaries in the verbatim are the operator's, not the repo's; each capability draws on a
different subsystem (notification/logger, backups, bot framework, ingest/bus, Passport/warm, workflows).
One lane reading all six would average itself across them — strong on the subsystem it happened to
probe deeply, shallow elsewhere — and its single score would be unauditable. Six lanes produce six
independently-evidenced scores, and a contradiction between them is itself a finding.

## C2 — Why the two fix lanes were allowed to run *during* the audit wave

`S1 bus inversion` and `env-roadrunner` do not need wave 1's findings: their frictions were already
proven with file:line evidence and, in S1's case, settled by decisions D-039…D-044 and a set of RED
tests that already define the contract. Waiting would have serialized the only two pieces of work with
zero open questions. **S1 specifically cannot collide with the audits**: the audit lanes are
read-only, so a file S1 edits while an audit lane reads it changes nothing about the audit's verdict
beyond snapshot timing — and S1's own evidence file records what changed and when.

## C3 — Why probes are allowed under `/tmp` and not under the repo

`v15-audit` must *attempt* the `allowed_types` bypass, and a bypass probe that lives in the tree is a
credential-scan and CI liability forever. `/tmp/v15-probe-*.php` gives a real, reproducible attempt
(pasted output is the evidence) with no artifact left behind. The rule is stated in the prompt so the
lane does not "helpfully" commit a probe.

## C4 — Why `env-roadrunner` owns no `src/` at all

Installing and booting RoadRunner is environment + host-runbook work. Letting it touch `src/` to
"wire the worker in properly" would put it in the same files as any wave-2 config fix, and the
recommendation in `.brain/evidence/v1-live-reachability.md` is explicitly to prove *reachability* —
the runbook, not a refactor. Its success criterion is a pasted boot log, and a scope narrowed to
that criterion can actually be achieved by a lane that keeps failing for environmental reasons.

## C5 — Why replies are capped to a few lines

Not stylistic. Parent turns were failing with `400` and the correlation with payload size was
observed directly. A lane that writes its full report to its evidence file and replies with
*score + friction count + top-3 titles* delivers the same information to fan-in at ~1% of the bytes.
Evidence goes to disk; chat carries the index.

## C6 — What "full" means in *"just do them full"*

Read as: no friction is closed merely because a gate that was reachable happened to pass. Each of the
six must be **reachable from a real host install with live-run evidence** — which means some parts
legitimately end as *operator-gated blocked* (funded account, dedicated bot, `TELEGRAM_WEB_ENABLED`
stays V2) and are reported as such. The alternative — scoring them up to 100 by reinterpreting the
requirement — would satisfy the word "full" while defeating it.

## C7 — Why the verbatim archive got a new file for a question about old verbatims

The operator asked what V1 *was* — an old question with a new timestamp. Indexing the question itself
(1616 entries) means the moment where the operator re-declared scope is retrievable later, distinct
from the moment scope was originally set. Future "why did we re-open V1 in October?" has an answer
with a digest.
