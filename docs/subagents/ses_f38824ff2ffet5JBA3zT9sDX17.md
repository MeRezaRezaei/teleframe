# Subagent report `ses_f38824ff2ffet5JBA3zT9sDX17`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b0cbdc3ffe0ckziavsj1K3zL`
- title: Audit docs vs reality (@general subagent)
- started: 2026-09-22T05:01:38Z
- messages: 109
- tokens in/out/reasoning: 241132/85825/0

---

Audit complete. Wrote `/home/me/Documents/projects/HAND_OF_THE_KING/docs/research/11f_docs_audit.md`.

**11f Docs-audit verdict (all claims re-verified, not just recalled):**

- **Docs largely match reality** — surfaces, test counts, scheduler `15 3 * * *`, OCR seams, review-engine weights, Meili state all verify; no fabricated features found.
- **COMPLETE_GUIDE lags ~20 waves**: no G10/PreExamGuide mention at all (surface exists + tested), §5 test map still says 183/951 (reality 356/1797), S1 claims `POST /auth/token` (real route is `GET /token`).
- **One place the fixed-point chain self-contradicts**: `verbatim-goals.md` G8 still `[ ]` "NOT done" while `verbatim-report.md` claims G1-G10 all check-marked — plus a live `SearchHttpTest` Meili flake today makes "suite green end to end" unreproducible (documented wave-36 cause).

Also spotted: full suite → 355 passed / 1 failed / 4 skipped / 1794 assertions.
