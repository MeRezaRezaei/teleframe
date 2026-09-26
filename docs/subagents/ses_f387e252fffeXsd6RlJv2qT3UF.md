# Subagent report `ses_f387e252fffeXsd6RlJv2qT3UF`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b1ee283ffeojGnpb9gM0ghMK`
- title: Research L1 m=4 route verdict (@general subagent)
- started: 2026-09-22T05:06:11Z
- messages: 38
- tokens in/out/reasoning: 408758/123106/0

---

G9 written and verified against both primary sources. Summary:

## Verdict: L1 route is VALID, with corrections

- **Formula (confirmed by 2 independent papers):** μ̄₁₂₃₄ = **−1/48** · Σ_{J<I} (−1)^{|J|} P₀^{(3)}(L_J;1), summed over **all 16 subsequences** of 1234.
- **Corrected vs L1/brief:** sign is **−** (both M-Y Thm 1.2 and Kotorii Thm 1.1 give −1/48); the object is the **HOMFLYPT lowest-coefficient polynomial P₀**, 3rd *t*-derivative at *t=1* — **not** ∇'''(0), which is ≡ 0 for every knot (Conway is even in z), so L1's spelling would prove the gate false.
- **Boundary:** only applies when all length-≤3 Milnor link-homotopy invariants vanish (M-Y §7: split-two-Hopf-links alternate sum 24 ≠ 0 mod 48). This matches the repo's existing exact-`mu_bar` lk guard.
- **Paper author corrected:** arXiv:1503.08026 is **Kotorii** (string-link version), not Meilhan.

## Consequences

- `mu_bar_1234` gets a second sourced derivation (fusion formula) cross-checked against the GREEN Kodani–Nosaka Magnus path.
- `beta4`/`gamma4` are **not needed** for μ̄₁₂₃₄ and stay G8-locked (different object — the Akhmet'ev M-invariant as assembled `M`).

## Tool-chain note

- OOMOL/`oo` CLI = connector search only (**not** scientific semantic search — matches G8, still the AGENTS.md PRIMARY gap).
- Worked: **firecrawl CLI** (arXiv HTML + ar5iv) + arXiv API + OpenAlex. Semantic Scholar: HTTP 429.

## Blockages / next

- Repo has **no HOMFLYPT/Conway machinery** (grep-verified); route needs new Layer-1 `homflypt_lowest_coefficient` + `fusion_knot_of_subsequence` primitives. P₀-via-Alexander shortcut not licensed by what I fetched (sub-gap) — implement skein recursion instead.

`gaps/G9_l1_m4_route.md` written with all verbatim quotes + locators. Stopping here — want me to open sub-gap G9.1 (fusion/HOMFLYPT machinery) or leave the paper trail as the deliverable?
