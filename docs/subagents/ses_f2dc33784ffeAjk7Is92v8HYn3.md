# Subagent report `ses_f2dc33784ffeAjk7Is92v8HYn3`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b1ee283ffeojGnpb9gM0ghMK`
- title: M5 fused braid input research (@general subagent)
- started: 2026-09-24T07:06:33Z
- messages: 16
- tokens in/out/reasoning: 104066/24424/0

---

Research complete. Here is the brief.

---

# Research brief — published INPUT DATA for the m=5 rubberband-family fused knot

## (a) FOUND: the concrete 5-component input, with source

**The m=5 braid input is the 5th member of the same published Knot Atlas family the repo already used for m=4** (`examples/brunnian4.json`). I verified this in-session: the published recursion, folded for n=4, reproduces `brunnian4.json` **byte-for-byte**.

**Source.** Knot Atlas wiki page ""Rubberband" Brunnian Links", https://katlas.org/wiki/"Rubberband"_Brunnian_Links (last edited 2013-10-20; the page Wikipedia's *Brunnian link* article cites as its ref [2] for the family). **Honesty flag: this is a wiki/database page (Knot Atlas, Bar-Natan et al.), NOT an arXiv/journal paper** — it is also the exact source the repo already cites for m=4 (`gaps/G3_ground_truth_braids.md:31`, "Source: https://katlas.org/wiki/…"). No paper under "rubber band/rubberband" terminology exists in arXiv (see (b)).

**Published recursion, verbatim (the page's own Mathematica code):**
```
BR /: Inverse[BR[n_, l_List]] := BR[n, -Reverse[l]];
BR /: BR[n1_, l1_] ** BR[n2_, l2_] := BR[Max[n1, n2], Join[l1, l2]];
BrunnianBraid[2] = BR[2, {1, 1}];
BrunnianBraid[n_] /; n > 2 := Module[{b0}, b0 = BrunnianBraid[n - 1];
  ((b0 ** BR[n, {n - 1, n - 1}]) ** Inverse[b0]) ** BR[n, {1 - n, 1 - n}]]
```
i.e. **iterated commutator of full twists per component**: `[[[…[σ₁²,σ₂²],σ₃²],…],σ_{n-1}²]`. Checked n=3 → closure = Borromean rings word (G13 known fact), n=4 → = `brunnian4.json`.

**The 5th member — `BrunnianBraid[5]`** (mechanical n=5 instance of the published recursion; executed in-session, len 44, 5 strands):

```
strands: 5
[1,1,2,2,-1,-1,-2,-2, 3,3,2,2,1,1,-2,-2,-1,-1,-3,-3,
 4,4, 3,3,1,1,2,2,-1,-1,-2,-2,-3,-3,2,2,1,1,-2,-2,-1,-1, -4,-4]
```
Labeled: `(BrunnianBraid[4]) · σ₄² · Inverse(BrunnianBraid[4]) · σ₄⁻²`. **WORD NOT PRINTED on the page** — it follows from the published recursion exactly as the repo folded the n=4 case; this boundary is flagged per honesty doctrine. The page itself prints the n=5 family analogue only as the **PD/MorseLink "rubberband ring-chain" variant** `RubberBandBrunnian[5]` (40 crossings; verbatim PD rule `K0` + `Join@@Table[K0 /. j_Integer :> j + 16 k, {k, 0, 4}] /. {80->0,81->1,82->2,83->3}`, `K0 = PD[X[1,10,5,12], X[2,12,6,14], X[5,11,8,13], X[6,13,9,15], X[10,0,16,4], X[11,4,17,8], X[14,7,19,3], X[15,9,18,7]]`, and that link's Jones polynomial).

**Two-family honesty caveat (matters for the gate):** the page's `RubberBandBrunnian[n]` (ring-chain, PD/Morse form) and `BrunnianBraid[n]` (commutator-of-twists braid) are **not the same link** (different Jones polynomials already at n=3). The repo's m=4 input is the **braid** form; m=5 must therefore use **`BrunnianBraid[5]`** (shown above), same construction as m=4. The repo-side fused knot = `BrunnianBraid[5]` + Kotorii fan `b_I` (5-strand, `σ₄⁻¹σ₃⁻¹σ₂⁻¹σ₁⁻¹` = `[-4,-3,-2,-1]`, per `gaps/G9_l1_m4_route.md §7`) — that is repo machinery, not published data.

## (b) NOT FOUND (honest)

1. **No peer-reviewed paper** (arXiv/Geom. Topol./JKTR/JGP) publishes the rubberband-family braid word or *any* fused/5-component data for its 5th member, and **no paper publishes μ̄₁₂₃₄₅ or the HOMFLYPT lowest-z of the 5th member**. arXiv all-field: `"rubber band link"`→0, `"rubberband" AND "link"`→0, `"Brunnian" AND "rubber"`→0, `"5-component" AND "Brunnian"`→0, `"Borromean" AND "braid" AND "HOMFLYPT"`→0. Author runs: `au:Kotorii` (15) and `au:Meilhan AND au:Yasuhara` (14) contain **no** rubberband-family paper (the fusion/reference set is M-Y 1002.1803, K-Y 1304.1870, Kotorii 1503.08026 — already in the repo).
2. **No explicit `BrunnianBraid[5]` list** anywhere: the page plots/Draws and gives Jones only (n=4 braid; n=5 only the PD/Morse form). The n=5 braid word above is the recursion's next instance, not a printed literal.
3. **No published fused-knot / 5-component closure** of the 5th member (the fused form is the repo's Kotorii construction, never published for any owner).
4. **No μ̄₁₂₃₄₅ value** anywhere — consistency with the repo's own `readiness_refs.md` "NOT FOUND: any published integer μ̄₁₂₃₄ for the fixture links; +1 remains repo-computed."

## (c) Repo files relied on
`gaps/readiness_refs.md` (m=4 source registry), `gaps/G13_m4_completion.md` (Kotorii/M-Y/K-N sign + no-E₄-braid), `gaps/G9_l1_m4_route.md` §7 (fusion machinery, fan), `gaps/G10_homflypt_skein_revisit.md` §2/§5 (fused word = `brunnian4.json` + `[-3,-2,-1]`), `gaps/G3_ground_truth_braids.md:31` (katlas source), `gaps/readiness_engine.md` (fused 23-letter word, P₀‴=−48), `README_M4.md:36-38` (word = "[[[σ₁²,σ₂²],σ₃²]]-style nesting"), `examples/brunnian4.json`, `docs/verbatim.md:1632-1663` + `docs/verbatim-goals.md:428-437` (the "do the 5, same as m4" directive).

## Sources actually searched (verbatim list)
arXiv API `export.arxiv.org` (7 query families above); `katlas.org/wiki/"Rubberband"_Brunnian_Links` (full retrieval, 2026-09-24); `en.wikipedia.org/wiki/Brunnian_link` (retrieved; cites katlas family page as ref [2]); Firecrawl web search (2 queries; only the katlas page + irrelevant hits); GitHub trees `nhannht/KnotTheory` (533 files) and `Mathics3/Mathics3-Package-KnotTheory` (86 files) — **no `*[Rr]ubber*` sources** (recursion not ported to code repos); `kurims.kyoto-u.ac.jp` RIMS1520 PDF (fetched; no text-extraction tool in sandbox, arXiv index shows no rubber-band braid); GitHub code search (401, auth required — noted as blocked).

**Recommendation:** adopt `BrunnianBraid[5]` (44-letter word above) as the m=5 input; route it through the existing M-Y/Kotorii + P-T fusion machinery exactly as m=4. Verify the m=5 boundary condition (all length-≤4 Milnor link-homotopy invariants vanish) repo-side before trusting the k=4 formula — that is the repo's gate, not researched here.
