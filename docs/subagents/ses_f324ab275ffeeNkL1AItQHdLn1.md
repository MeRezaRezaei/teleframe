# Subagent report `ses_f324ab275ffeeNkL1AItQHdLn1`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d2341a4ffed4K5LS3DRIShR9`
- title: GOAL 19 kernel reprobe refine (@general subagent)
- started: 2026-09-23T10:00:06Z
- messages: 85
- tokens in/out/reasoning: 791595/39339/16779

---

**Final GOAL 19 kernel table (30 anchors, floor 0.0):**

| metric | BEFORE (live) | GOAL 18 | NOW |
|---|---|---|---|
| top-1 | 20/30 (66.7%) | 26/30 (86.7%) | **24/30 (80.0%)** |
| top-5 | 29/30 (96.7%) | 28/30 (93.3%) | **28/30 (93.3%)** |

**Verdict: NOT MET — top-1 24<26 AND top-5 28<29 (85/95 never weakened).** Floor grid {0,0.25,0.35,0.5}: regressions fixed at 0.0–0.35 (وقف t1+t5 ✓, شرط صفت t5 ✓), 0.5 collapses (19/22, 0/2). Lead-in is a trade: both targets back in top-5 but new anchors dropped — net t5 unchanged, t1 −2.

**Residual:** penal `تعزیر چیست؟` (t1+t5), labor `سازمان تأمین اجتماعی…` (t1+t5; re-lost GOAL-18 fix), civil `شرط صفت`/`بیع از روی نمونه` (t1=n, near-threshold mass races), penal-1392 ×2 (t1=n; ۱۳۷۰-domain bleed, rank 5). Leading cause: added civil chunks crowd pooled top-k; fixes sit ~0.05 from threshold. **GOAL 20 sketch withheld** (precondition = both gates green). Restart was resume-safe: skipped 5,184, embedded 1,878 @1842.9s (loading 19.8 peak).

**Docs:** `docs/dev/relevance-eval.md:448` §GOAL 19 (tables, residuals, why-failed).

**Cleanup:** `law_chunks_probe2` deleted; /tmp logs+jsons kept as evidence; no processes left.

**Parity:** law_chunks 29,808 / 384 29,808 / en_384 7,081 / meili 29,808+7,081 — untouched.

**Gates:** test 239 (237 pass/2 skip/0 fail), pint passed, phpstan 0 errors. No commit.
