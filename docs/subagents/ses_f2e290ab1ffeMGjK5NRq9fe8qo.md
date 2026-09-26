# Subagent report `ses_f2e290ab1ffeMGjK5NRq9fe8qo`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b1ee283ffeojGnpb9gM0ghMK`
- title: Audit A3: ground truth + which 4 (@general subagent)
- started: 2026-09-24T05:15:20Z
- messages: 19
- tokens in/out/reasoning: 40999/15877/0

---

**SKEPTIC AUDIT A3 — m=4 ground truth**

**1. Ground-truth table** (re-ran `tests/` → **115 passed, 2 xfailed**; values re-printed live):

| Value | Source (quoted in repo) | Reproduced | Same path as R4? |
|---|---|---|---|
| μ̄₁₂₃(Borromean) = −1 | Milnor via arXiv:2412.18075: "µ_ijn(L) = −1" (myhill.txt:1368); K-N C.1 | ✓ fusion m3-avatar −1, aligned walk −1 | ✓ walk/fusion both |
| {(1,1,2,2):+1, (1,2,1,2):−2, (2,1,2,1):−2, (2,2,1,1):+1} | K-N 1709.07335 §6.2 (G4:274–276) — **Whitehead = 2-component link, repeated indices** | ✓ exact Fractions | ✗ **not** fusion; `psi_series_walk` sibling |
| E₃/E₄: \|μ̄\|=1, E₄=+1 | Lemma C.3 magnitude; +1 sign = C.1 (−1)^m | ✓ `mu_bar_milnor_link_E` E3=+1(abs), E4=+1 | longitude path; magnitude published, +1 sign-class |

**2. R4's +1 vs literature:** **No published value for the rubberband link exists in the repo's corpus.** The +1 = M-Y/Kotorii formula output (−1/48·(−48)) + aligned walk + E₄-longitude sign-corroboration — self-consistency + calibrated machinery, **not** a literature match. Red flag: literal C.1 factor (−1)^(m−k+1)|_{k=1}=(−1)^m = {m3:−1, m4:+1}, but code applies **{+1,−1}** (longitude.py:209) — the flip is set (leaving −1 classical, turning walk −1→+1 to equal fusion), i.e. *calibrated*, not predicted.

**3. Which "4":** verbatim (verbatim.md:1627): "making four complete… full 4 calculation". **Meaning 1 (μ̄₁₂₃₄) = satisfied** (announced). **Meaning 2 (P₄ / M-assembly) = NOT done** — G13 §A.1 DEFERRED, Tasks 7–8 LOCKED, strict xfail; report §4.5 disclaims P₄ explicitly. Honest reading of "the program does not provide correct answer for 4 or more links" (G1) arguably includes Meaning 2.

**4. Missing piece:** a published distinct-index μ̄₁₂₃₄ of a true 4-component link through `mu_bar_1234_fusion` itself (cyclic family won't do — it's 2-component + walk-path). Unobtainable for E₄ (no braid word); so the honest completion is to announce "+1 computed + sign-calibrated, not literature-matched."

**5. Confidence:** HIGH (all values re-run); sign-analysis MEDIUM-HIGH.
