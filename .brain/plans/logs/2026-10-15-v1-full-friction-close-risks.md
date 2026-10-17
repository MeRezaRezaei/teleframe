# PLAN LOG — RISKS: Version One full friction close

**Plan:** `.brain/plans/2026-10-15-v1-full-friction-close-worktree.md`
**Companion logs:** `…-summary.md` · `…-changelog.md` · `…-considerations.md`

Each risk: what it is, the evidence it is real, and the mitigation baked into the plan.

## R1 — Upstream instability silently loses a lane's work

**Evidence:** repeated parent-turn `400`/`503` failures cancelled all eight children mid-run;
`resume_delegation` accepted them, but six returned `child_rejected` on the next sweep and one
resumed-then-rejected. `child_rejected` is terminal — resume cannot fetch it.

**Mitigation:** every lane writes to **its own evidence file on disk as it goes**, never to chat, so a
killed lane leaves partial evidence instead of nothing; re-dispatch prompts are fully self-contained;
lane replies are capped to a few lines so the parent's own turn stays small. **Residual risk:** a lane
killed between two writes leaves an evidence file that looks complete but isn't — fan-in must check
for a verdict section, not just file existence.

## R2 — Sub-agent false positives: a lane reports its children complete when they are not

**Evidence:** operator's directive names this explicitly — children "might think their sub agents are
working but it's a false positive", and the `Latest sub-agent reply` line in a status response is
**cached and never updates**.

**Mitigation:** status is authoritative only for liveness, never for completion; every lane's
completion claim is checked against **artifacts on disk** (its evidence file with pasted outputs), and
the final verify lane re-reads the tree itself. No lane's self-report is accepted as its result.

## R3 — The score ledger is known stale, so scores could be *fabricated forward*

**Evidence:** `.brain/verbatim-goals.md` records the scores as stale at **both** prior re-scores; the
Passport surface contradiction (ledger says absent, tree has 59 files) proves drift is real and
two-directional.

**Mitigation:** every audit lane is told in its prompt: *measure, do not carry forward old numbers*.
A score with no pasted command output behind it is treated as **unverifiable**, not as a score.

## R4 — Parallel lanes collide on shared files

**Evidence:** six audits plus two fix lanes in one tree; AGENTS.md's own single-package table shows
capabilities sharing `src/Laravel/`, migrations and docs.

**Mitigation:** fence + NOT-list per node in the work tree; fix lanes own disjoint directories
(`src/Teleframe/Bus/**` vs. the env lane owning **no `src/` at all**); only the orchestrator touches
`.brain/verbatim*`. **Residual risk:** two fix lanes in wave 2 could still want the same file — wave 2
must re-run collision analysis rather than inherit this wave's.

## R5 — A red gate gets run around instead of reported

**Evidence:** AGENTS.md forbids the full suite locally and requires `timeout -k 5` on every command;
the temptation under delivery pressure is exactly now.

**Mitigation:** verification commands are enumerated **in each prompt**, not left to lane judgment;
every prompt repeats "NEVER the full suite, never `composer verify`, never bare `vendor/bin/phpunit`".
Exit 124 is to be *named and reported*, never retried until green.

## R6 — Touching things this plan must not touch

**Evidence:** standing prohibitions — no widening `src/Teleframe/Warm/LiveEndpointPolicy.php`; no
dialing the operator's real Telegram account; no reading `.env` values; a **shared** Temporal server
at `127.0.0.1:7233` used by another project; zero-regex enforcement in `src/Teleframe/**` and
`src/Core/**`; no hand-editing `@generated`.

**Mitigation:** each prohibition is written into the prompt of **the lane that could plausibly violate
it** (Temporal → `v16-audit`; env mutations → `env-roadrunner`; regex → every lane), rather than
being assumed known. A prohibition nobody was told is a prohibition nobody enforced.

## R7 — Scope creep into V2 or into "fixing" the intentional schema gap

**Evidence:** the 227-wire vs 229-schema gap invites a well-meaning lane to "correct" it; the
official Web view is an explicit V2 item behind `TELEGRAM_WEB_ENABLED`.

**Mitigation:** `v16-audit` is told in-prompt to report the gap as intentional; no lane in this wave
owns the Web view. **Residual risk:** low, but wave-2 fix prompts must restate it — a fix lane has
write access and therefore the ability to break what an audit lane only observed.
