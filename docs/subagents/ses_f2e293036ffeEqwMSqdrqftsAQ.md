# Subagent report `ses_f2e293036ffeEqwMSqdrqftsAQ`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b1ee283ffeojGnpb9gM0ghMK`
- title: Audit A2: alignment fudge check (@general subagent)
- started: 2026-09-24T05:15:11Z
- messages: 14
- tokens in/out/reasoning: 25730/9923/0

---

All checks complete. Here is the audit.

## SKEPTIC AUDIT A2 — Verdict: legitimate convention pin (with one honest caveat)

**(1) Diff summary of d0425d9a** — The raw walk's output was **NOT changed**. The commit added a *new* function `under_only_longitude_psi_kn_convention` (longitude.py:185-218) that calls the untouched `under_only_longitude_psi` and multiplies by `_KN_C1_FIRST_INVARIANT_ALIGNMENT = {3: 1, 4: −1}` — a **per-order dict** (map `factor(m) = (−1)^m / raw(−1)`, i.e. ×+1 for odd m, ×−1 for even m), **not a global flip**. Unpinned m raise `ValueError`. `m4fusion.py`/`milnor.py` untouched (fusion fn body byte-identical pre→post).

**(2) Raw −1 stays live and pinned** — yes. tests/test_g11_longitude_convention.py:80: `assert under_only_longitude_psi(RUBBERBAND, 0, 4).get((1, 2, 3, 4), 0) == Fraction(-1)`. Ran it: raw m4 = −1, aligned m4 = +1, raw/aln m3 = −1 (anchor untouched), m5 → ValueError. 15 passed/1 xfailed on the two files; full suite 115 passed/2 xfailed (matches commit claim).

**(3) K-N C.1 reading** — verified against `.firecrawl/kn170907335.md:791-798` (ar5iv, eq. 14): prefactor `(−1)^(m−k+1)` on `Υ_m∘f_m(𝔩_k)_{(1,m)}`; the text itself explains the "previous results are only for f_m(𝔩_k) with k=1". So k=1 ⟹ `(−1)^m` ⟹ m=3→−1, m=4→+1. The map **follows the theorem exactly**; arithmetic is `(−1)^m / raw`, and **Borromean μ̄₁₂₃=−1 matches the raw path with no alignment** (factor +1).

**(4) Before/after** — pre-commit (74da495), G11 §4.3 documented fusion **+1** vs gauge walk **−1** as an unresolved convention-class disagreement with a retained strict xfail. G13 Item 3 (e004dbe) adjudicated it by fetching the theorem first; d0425d9 implemented that ruling. Documented at G11 §10, G13 §A.2 — not silent. The ± is convention: the gaps cite (myhill.txt:1435-1436) "a_I = −μ̄_I when I has length 3 or 4" — an overall sign ambiguity is *published*, not an error.

**(5) Verdict** — Legitimate. Strongest pro: the alignment factor is *derived* from the quoted theorem (`(−1)^m`), is per-order, refuses unpinned orders, and the +1 was independently present in TWO untouched paths (fusion, E₄-longitude) — so +1 was not manufactured; the fudge test would show fabricated agreement. Strongest con: the theorem pins E₄, but the rubberband isn't E₄ (no published rubberband value; G11 §4.3 said "no source can adjudicate"), so transferring the E_m-family sign class to the rubberband is an inference. That inference, not the arithmetic, is the soft step. Caveat noted in gaps transparency.

**Confidence: 85%** — recorded, tested, and near-tamper-proof (raw −1 live-pinned, unpinned orders raise); residual risk is the rubberband↔E₄ class identification.
