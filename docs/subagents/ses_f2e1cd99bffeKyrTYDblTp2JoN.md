# Subagent report `ses_f2e1cd99bffeKyrTYDblTp2JoN`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b1ee283ffeojGnpb9gM0ghMK`
- title: Readiness E: out-of-repo HOMFLYPT (@general subagent)
- started: 2026-09-24T05:28:39Z
- messages: 61
- tokens in/out/reasoning: 229632/76635/0

---

Verification complete. `gaps/readiness_engine.md` written (my exclusive deliverable); repo tests still green.

## Readiness Gate — μ̄₁₂₃₄(rubberband) = +1

**Baseline (repo, read-only):** `pytest tests/test_m4_fusion_real.py -q` → 7 passed, 1 xfailed. Repo `mu_bar_1234_fusion` = +1; fused knot word length 23, 4 strands, P₀ = 3t⁻²−3t⁻⁴+t⁻⁶, P₀‴ = −48.

**Engine used: clean-room independent HOMFLYPT** (Przytycki–Traczyk resolving tree, M-Y skein) at `/tmp/codeg-acp/1585-7a0da703/opencode/readiness/engine_homflypt.py`, Python 3.12 venv. Priority engines all blocked with evidence: pyknotid 0.5.3 has no HOMFLYPT + planarity build fails (no Python.h); snappy 3.3.2 lacks `Link.homflypt`; older snappy wheels cp27–cp310 only; sage/sagemath-knots not installable; knotpy off PyPI.

**Validation — three independent layers:**
1. **vs repo:** 12/12 full (t,z) polynomials equal monomial-for-monomial (incl. all z-degrees), P₀‴ equal everywhere.
2. **vs published Knot Atlas (live-fetched):** 3₁, 4₁, 5₁ — engine on the Atlas's *own* braid words reproduces the tabulated (a,z) polynomials exactly under **a = t⁻¹**, including z²/z⁴ terms. Convention mapping fully pinned.
3. **G10 conflict resolved:** Atlas 5_1 = mirror braid BR(2,{−1⁵}); G10's t⁴(3−2t²) (right-hand T(2,5)) and Atlas's −2a⁶+3a⁴ are both engine-consistent.

**Gate:** fused P₀‴ = **−48** → μ̄ = −(1/48)(−48) = **+1**. **EXTERNAL AGREEMENT.**

Raw polynomials: `out/engine_results.json`, `out/repo_results.json` (scratch). Deliverable: `gaps/readiness_engine.md`.
