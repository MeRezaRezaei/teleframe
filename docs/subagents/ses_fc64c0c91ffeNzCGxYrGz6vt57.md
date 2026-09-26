# Subagent report `ses_fc64c0c91ffeNzCGxYrGz6vt57`

- agent: `explore`
- model: `{"id":"opencode/hy3-free","providerID":"opencode-omniroute","variant":"high"}`
- parent session: `ses_fc69f262dffe5p1hTIPd4VNrkf`
- title: Extract Milnor link braid + mu rule (@explore subagent)
- started: 2026-08-25T16:14:49Z
- messages: 5
- tokens in/out/reasoning: 81163/2144/6255

---

## Findings from Kodani–Nosaka 1709.07335 (unipotent Magnus / Milnor invariants)

### 1. Construction of the Milnor link E_m — NO Artin braid word is given

The paper does **not** state a braid word in Artin generators σ_i for the closure giving the m-component Milnor/Brunnian link. Instead:

- **Figure 2** ("Milnor link of length m") is a planar diagram. The HTML alt-text shows the labeled arcs as `x1, x2, β, γ, α, x1, x2, x3, x4, x_{-m+2}, x_{-m+1}, x_m` — i.e. a diagrammatic picture, not a σ-word. (Line 930: "Figure 2: Whitehead link and Milnor link of length m.")
- The paper's sole explicit data for E_m are the **longitude words** in Lemma C.3 (Appendix C, lines 1594–1619). With `[g,h]=ghg^{-1}h^{-1}` and meridians `x_1,…,x_n` from Figure 2:

  ```
  𝔩_k   = [ ([[[⋯[[x1,x2],x3]⋯],x_{k-1}]),
             ([[[⋯[[x_m, x_{m-1}^{-1}], x_{m-2}^{-1}]⋯], x_{k+1}^{-1}])^{-1} ]^{-1}     (k < m-1)

  𝔩_m   = [[[⋯[[x1,x2],x3]⋯],x_{m-2}],x_{m-1}]

  𝔩_{m-1}= [[[⋯[[x1,x2],x3]⋯],x_{m-2}],x_m
  ```

  (Exact quotes: line 1606 `𝔩_k = [([[⋯[[x1,x2],x3]⋯],x_{k-1}]), ([[⋯[[x_m,x_{m-1}^{-1}],x_{m-2}^{-1}]⋯],x_{k+1}^{-1}])^{-1}]^{-1}`; line 1612 `𝔩_m = [[[⋯[[x1,x2],x3]⋯],x_{m-2}],x_{m-1}]`; line 1618 `𝔩_{m-1} = [[[⋯[[x1,x2],x3]⋯],x_{m-2}],x_m]`.)

- The paper explicitly notes (line 1625): *"the Milnor link with 3 components is merely the Borromean rings"* and that higher ones are built by Bing-doubling. So **m=3 ⇒ Borromean rings**; no separate m=4 longitude list is written, but Lemma C.3 above covers it generically.

### 2. Reading off μ from Ψ_m(j)

- Definition (line 510): `Ψ_m(j) := Υ_{m+1}(x_j)^{-1} · B_{N_j}^{-ε_{N_j}} · 𝒞(α_{N_j}) · B_{N_j}^{ε_{N_j}} ∈ Υ_{m+1}(Q_{m+1})`, and in the proof (line 546): **`Ψ_m(j) = Υ_m([x_j^{-1}, ℬ^{-1}])`** (with `ℬ = B_1^{ε_1}⋯B_{N_j}^{ε_{N_j}}`).
- **The invariant is the (1, m+1)-entry.** Per line 327, `y ∈ Q_{m+1}` iff `Υ_{m+1}(y) = I + ω E_{1,m+1}`; line 377 notes the relevant choice is "in the (1,m+1)-entry." Thus the (1,m+1)-entry of `Ψ_m(j)` is the polynomial `ω ∈ Ω_{m+1}` encoding the m-th Milnor μ-invariant (equivalently the (1,m)-entry of `Υ_m∘f_m(𝔩_j)`).
- **Monomial coefficients:** `μ(j, j_2, …, j_m)` = coefficient of the ordered monomial `λ_1^{(j)} λ_2^{(j_2)} ⋯ λ_m^{(j_m)}` in that (1,m+1)-entry. Evidence (line 1007): *"μ(ijkl) is originally defined by the coefficient of λ_1^{(i)} λ_2^{(j)} λ_3^{(k)} of Υ_3 ∘ f_3(𝔩_l)"* — generalized to degree m. Theorem C.1 (line 1547) gives the explicit (1,m)-entry form.
- **Symmetry / invariance example:** The concrete "Ψ_m(1)(1,5)" type relation is the Whitehead-link balance (line 991): **`Ψ_4(1)_{(1,5)} = −Ψ_4(2)_{(1,5)} = −[[[λ_1^{(1)},λ_2^{(2)}],λ_3^{(1)}],λ_4^{(2)}]`**. For Milnor links, Theorem C.1 comments (lines 1559–1565) on the "symmetry cyclic relation" of [M1,M2] and notes that for `m ≥ 4` the `k ≠ 1` invariants are **not** recoverable from `k=1` by linear independence.
- **§6.3 concrete values (E_4 / μ_1234):** §6.3 does **not** give an explicit `μ_1234` number. Its worked examples are the Borromean rings (`6^3_2`) and other 3-component / 2-component links. For E_4, Theorem C.1 with `m=4, k=1` gives the (1,4)-entry as
  ```
  (-1)^{4} [ λ_1^{(1)} ,  [[[λ^{(4)}_1, λ^{(3)}_2], λ^{(2)}_3], λ^{(2)}_4] ]
  ```
  whose `λ_1^{(1)}λ_2^{(2)}λ_3^{(3)}λ_4^{(4)}` coefficient is the μ_1234 value (±1 by the bracket structure), but the paper leaves it in this bracket form rather than stating "μ_1234 = 1."

### 3. Borromean closure = (σ1 σ2^{-1})^3 and |μ_123|=1 — NOT stated in this paper

- A grep of the entire fetched file confirms there is **no** occurrence of `σ1 σ2^{-1}`, any braid word, or the literal string `μ_123` / `|μ_{123}|=1`. The paper never discusses braid presentations.
- What it does say about the Borromean rings:
  - Line 1625 / 1144: the 3-component Milnor link *is* the Borromean rings (`6^3_2`).
  - Example 6.3 (lines 1144–1145): *"the first non-vanishing invariant `μ̄_L^3(j)` is `[[λ_1^{(j)},λ_2^{(j+1)}],λ_3^{(j+2)}]]` with `j∈ℤ/3`."* Using the n=3 bracket expansion (line 804: `[[λ1^(i),λ2^(j)],λ3^(k)] = λ1^i λ2^j λ3^k − λ2^i λ1^j λ3^k + λ3^i λ2^j λ1^k − λ2^i λ3^j λ1^k`), the coefficient of `λ_1^{(1)}λ_2^{(2)}λ_3^{(3)}` is **+1**, i.e. `μ_123 = 1` is only *implicitly* derivable — the paper itself never writes `μ_123 = 1` or `|μ_123| = 1` explicitly.

**Bottom line:** This paper describes E_m via Figure 2 + Lemma C.3 longitude commutators (no σ_i braid word), reads μ from the (1,m+1)-entry coefficient of `Ψ_m(j)=Υ_m([x_j^{-1},ℬ^{-1}])`, and never makes the braid-closure or `|μ_123|=1` claims you asked about — those must come from a different source.
