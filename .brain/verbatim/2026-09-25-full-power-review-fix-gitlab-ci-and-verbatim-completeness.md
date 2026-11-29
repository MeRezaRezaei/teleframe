# Verbatim (2026-09-25) — full-power review + fix-everything + docs + GitLab CI + verbatim completeness

Source: user messages to the multi-parallel-nested-subagent-goal-driven-development
conductor, 2026-09-25. Spelling fixes only, never paraphrased.

> fire review agents in full power
>
> there is a huge crash start over
>
> by the way do your recomandantion redis is not there to not get into use in
> fact its for optimizatin of this big app
>
> change git hub ci to gitlab ci
>
> the git lab cridits are not avalialbe at the moment you just ocntinue keep
> those tests for later
>
> Fix everything
>
> Yes, add usage docs
>
> make sure the verbatims are done

---

## Meaning (2026-09-25, orchestrator note — derived, never a substitute)

- **Line 1** ("fire review agents in full power") = Directive A: run the
  review/audit agents at full width on the 5 release areas. Done — 5
  auditors (security `300eef6d`, wire/schema `d5d6ff8a`,
  consumer/concurrency `d3fb75f8`, user-need `3f9511fe`, gates `287f6183`),
  2 CRITICAL + 7 MAJOR findings, user verdict "Fix everything" + "Yes, add
  usage docs".
- **Line 2** ("there is a huge crash start over") = Directive B: the parent
  session crashed twice mid-wave; recovery = verify clean, re-dispatch at
  full width, all waves landed.
- **Line 3** (backup-lock ruling) = Directive C: use Redis `SET NX EX` for
  the backup/prune per-set lock — Redis exists for optimization of this big
  app, not to sit unused. Implemented in the backup lock agent (raw SET NX EX
  via the adapter's underlying client, RelayTicketBroker precedent).
- **Line 4** ("change git hub ci to gitlab ci") = Directive D: replace
  GitHub Actions with GitLab CI — `.gitlab-ci.yml` (verify 8.3/8.4,
  regen-idempotence, pg-tests) committed `56b40abe`, GitHub workflow
  removed, `gitlab` remote added.
- **Line 5** (GitLab credits) = GitLab push + CI runs deferred — "keep those
  tests for later". `.gitlab-ci.yml` stays committed and ready; no CI runs.
- **Line 6** ("make sure the verbatims are done") = the CURRENT directive:
  the verbatim archive must be complete — every verbatim stored raw +
  indexed, and every extracted goal check-marked in
  `docs/verbatim-goals.md`. This file + the verbatim.md block + the index
  row are the archival response.