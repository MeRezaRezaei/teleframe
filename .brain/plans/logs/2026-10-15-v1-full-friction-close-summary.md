# PLAN LOG — SUMMARY: Version One full friction close

**Plan:** `.brain/plans/2026-10-15-v1-full-friction-close-worktree.md`
**Companion logs:** `…-changelog.md` · `…-risks.md` · `…-considerations.md`

## What this plan is

The operator's words, verbatim: *"read verbatims and tell me what i asked for version one which is
using this package indie another app of mine?"* and then *"just do them full and slove all their
frictions using brain methodology"*. The verbatim is captured at
`.brain/verbatim/2026-10-15-v1-what-i-asked-for-version-one.md` (3-leg verified, digest
`43090c47fb14`).

So the objective is not to restate V1 — V1 is already specced verbatim in
`.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:10-77` as six
capabilities, with the *"since i need it to get integrated into other project"* reason at
`.brain/verbatim/2026-09-25-notes.md:7794`. The objective is to **close every recorded friction**
until each of V1.1–V1.6 is reachable from a real host install with live-run evidence.

## How it was produced

Orientation read the prior plan (`.brain/plans/2026-10-13-v2-end-to-end.md` + its four logs), the
live-reachability evidence (`.brain/evidence/v1-live-reachability.md`), and the last re-score
(`.brain/verbatim-goals.md:4822`, 2026-10-12: V1.1 84, V1.2 78, V1.3 88, V1.4 90, V1.5 74, V1.6 84).
The ledger is **recorded as stale at both prior re-scores**, so no number was carried forward: every
lane re-measures against HEAD `c26b61ab`.

The work tree splits into eight fence-clean nodes — one audit lane per capability (V1.1…V1.6) plus
two fix lanes already known to be needed: `s1-bus-inversion` (the flow-runs-backwards defect,
D-039…D-044) and `env-roadrunner` (the RoadRunner recommendation that was never executed).

## The verbatim boundary, restated so it cannot drift

V1 = the six capabilities in the 2026-09-24 verbatim. V2 = the same six completed plus the official
Telegram Web view, gated behind `TELEGRAM_WEB_ENABLED`. There is no v3. The Layer 229-schema vs
Layer 227-wire gap is **intentional** and is reported, never "fixed". This plan does not touch V1.7+
scope, does not widen `src/Teleframe/Warm/LiveEndpointPolicy.php`, and does not dial the operator's
real Telegram account.

## The headline risk this plan is built around

The two prior re-scores both concluded the recorded scores were stale — and one lane's known
findings contradict the ledger outright: Passport's document surface now exists (59 files incl.
`PassportDocument.php`, `PassportDocumentResolver.php`, `PassportFileEnvelope.php`,
`SecureValueTraversal.php`, `setPassportDataErrors` in 5 `src/` files) whereas the ledger records it
absent, while the **`allowed_types` claim-bypass security finding is recorded as unfixed and sits in
V1.5 — the lowest-scoring capability at 74**. That is the highest-value single question in the wave,
which is why `v15-audit` is designated top priority and is told to build throwaway probes under
`/tmp/v15-probe-*.php` to *actually attempt* the bypass rather than read code and conclude.

## Honest limits of this plan

- **Audit lanes are read-only by design.** Wave 1 measures; wave 2 fixes. A friction found in wave 1
  is not fixed in wave 1 — it is ranked, then gets its own fix lane with its own fence. This is
  deliberate: measuring and fixing in one lane hides which change caused which result.
- **Live-host evidence cannot be fully produced here.** V1.5's allowlist half and the real-account
  walk remain operator-gated. The plan names which half is ours and which is the operator's; those
  will be reported as blocked, not scored up.
- **A clean gate is not a complete gate.** D-010 applies to this wave as much as any sweep: a gap
  found after fan-in is evidence the six-lane search was incomplete, and the reaction is another
  round, not a green report.
