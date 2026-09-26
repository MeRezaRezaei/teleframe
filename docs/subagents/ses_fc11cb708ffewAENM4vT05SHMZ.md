# Subagent report `ses_fc11cb708ffewAENM4vT05SHMZ`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fc11f3d01ffe4Fy6kG1J7I42e6`
- title: Review m=4 invariant work (@general subagent)
- started: 2026-08-26T16:24:37Z
- messages: 18
- tokens in/out/reasoning: 62352/29294/0

---

# Code Review: m=4 Milnor Deliverable (7efd94e..f9d4085)

## Verification Results (all run at the review head f9d4085, in a clean worktree)

- Suite: **57 passed, 2 xfailed** ✓ (matches expectation; the 59 on this checkout includes 2 tests from a later, out-of-scope commit `d631e6f`)
- CLI on `examples/brunnian4.json`: `mu_bar_1234 = 1, beta4 = 0, gamma4 = -1, P3_cycle = 0` ✓
- Ruff: clean ✓ (hygiene commit verified as typing/import-order only — no semantic drift)
- Additional probes I ran (these drive the findings below):
  - `milnor.mu_bar(BraidLink(brunnian4), 0,1,2,3)` — the project's own real calculator — returns **0** for the example input
  - CLI on the **empty 4-braid (4-component unlink)** still prints `mu_bar_1234 = 1`
  - CLI on a pure braid with nonzero lk prints `beta4 = n/a (error: KeyError)`, exit 0
  - `P4 + k·(product of all six lks)` passes all three Gap-C gates (demonstrated) — the gates do not pin P4

### Strengths

- **`m3_invariant` is verbatim-faithful** to the source (assemble.py:256-280 vs synthesized_knowledge.md 1.2; I checked every weight term by hand).
- **P3 is exactly the sourced formula** (poly.py:15-20), with correct hand-computed tests (P3(1,1,1)=3/4, P3(2,1,1)=7/2 both verified by hand).
- **`mu_bar_milnor_link_E` is a genuine computation**, not an echoed constant: it builds the Lemma C.3 E₄ longitude words (longitude.py:68-98) and extracts the Magnus coefficient; symmetric under reordering as claimed.
- **The honest calculator exists and works**: `milnor.mu_bar(link, ...)` runs the full Wirtinger→longitude→Magnus path on arbitrary braid input — the machinery to compute μ̄₁₂₃₄ properly is in the repo.
- Good sharpness tests: bumping split-sublink invariants must not move the value (test_assemble.py:136-150) is a genuinely good one-term-relation test. Fraction exactness throughout; clean key canonicalization; CLI exit codes 0/1/2 all verified working.
- The ruff commit is what it claims: I diffed the core modules — cosmetic only.

### Issues

#### Critical (Must Fix)

1. **The headline number is not computed from the input.** `cli.py:97`: `mu1234 = mu_bar_milnor_link_E((0, 1, 2, ))` is a constant (the invariant of the *Milnor link E₄*, a different link), not of the input braid. Consequences, all verified by running code:
   - `python -m negar_m4` on the **4-component unlink** prints `mu_bar_1234 = 1`.
   - On the shipped example, the project's own calculator returns **0** (`mu_bar(link,0,1,2,3) = 0`), and the project's own gap file says so: gaps/G3_ground_truth_braids.md:23-32 records this exact `[[σ1²,σ2²],σ3²]` "rubberband" family as link-homotopically trivial, μ̄₁₂₃₄ = 0, "usable as Brunnian fixtures, **NOT as μ̄ gates**" — yet it is the CLI's demo input, reported with μ̄ = 1.
   - `beta4 = 0` / `gamma4 = −1` are pure arithmetic propagation of that constant (all lks = 0 ⇒ all peel weights and P4 vanish ⇒ γ₄ = −μ, β₄ = 0). For the actual input link the defensible values are 0/0.
   The README (README_M4.md:49-59) discloses the anchoring, but the output line `mu_bar_1234 = 1` is an unqualified false statement about the input. **Fix**: print `mu_bar(link, 0,1,2,3)` for the input (it exists and works), and keep the E₄ Lemma-C.3 value as a separately-labeled gate/test (e.g. a `mu_bar_1234_E4_anchor` line or test-only assertion). G3's "no braid word for E₄ is known" justifies a missing demo fixture, not reporting a different link's invariant as the input's.

2. **P4 is an unsourced substitution of the prescribed formula, unrecorded in gaps/.** poly.py:41-68 implements `P4 = Σ P3 over the 4 cyclic triangles of the square`. The Gap-C spec (Ghys synthesis, §Gap C) prescribes a sum over the **5 pentagon triangulations with per-term degree-profile weights and associahedron cell counts** — including explicit disjoint-pair `(1,2)²(3,4)²`-type terms. None of that structure is used: `triangulations_pentagon()` (poly.py:23-38) is **dead code**, never called by P4; the docstring's "exactly as prescribed" (poly.py:59) is not supported by any citation; no `gaps/<GAP>.md` records this design decision, violating the project's governing no-guessing rule (AGENTS.md). Worse, the deviation is **not covered by the gates**: I demonstrated `P4 + k·∏(six lks)` passes all three Gap-C gates for any k (S4-invariant, vanishes on every gate input), so the gates cannot certify the chosen formula. Note also the spec itself is internally inconsistent — its prescribed disjoint-pair terms *violate* the spec's own Gate 3 on split inputs (verified: `(1,2)²(3,4)² ≠ 0` at `(a,0,0,0,0,c)` while the gate asserts 0). That contradiction is a real math question that must be researched and recorded in gaps/ **before** either formula is accepted — it was instead resolved silently by fiat.

#### Important (Should Fix)

3. **Gates pass for weak or structural reasons** (the mandate's "green for a mathematically wrong reason"):
   - Gate 2 (D4, test_p4_gates.py:57-67): the triangle set {123, 234, 341, 412} is a D4-orbit and P3 is symmetric, so *any* orbit-sum ansatz passes by construction — the gate constrains nothing about the m=4 structure.
   - Gates 1 and 3 pass because P3 contains the factor abc: every tested non-surviving term has a zero argument. Gate 3's cases all reduce to the m=3 property already tested in test_poly.py:17-20; it adds no m=4 constraint beyond excluding pure disjoint-pair products (which, per issue 2, the spec told you to include).
   - Gate 1 is only tested under full component detachment (three labels zero); the synthesis wording "one label set to 0" under the single-label reading fails for the implemented P4 (e.g. `P4(0,1,1,1,1,1) = 2·P3(1,1,1) ≠ P3`). The weaker reading was chosen without discussion.
4. **β₄/γ₄ are computable only when every pairwise lk is 0.** The CLI never computes sublink β(L_ij)/γ(L_ijk) tables; on any input with nonzero lk, `_triad_peel_sum`/`_pair_peel_sum` hit empty dicts and raise KeyError, rendered as `n/a (error: KeyError)` with **exit 0** (verified). The "valued pipeline" thus only produces numbers in the degenerate case where everything collapses to ±the constant. Either compute sublink invariants from the input (m=3 machinery exists) or refuse nonzero-lk input with a clear message and nonzero exit.
5. **The Gap-B weights are admitted free design, contradicting the spec's premise.** assemble.py:38-40 says "WEIGHT DESIGN (… free design constrained by one-term vanishing, reduction, and symmetry)", while the Ghys synthesis Gap B says the weights "are **not free parameters**: they are forced by the one-term relation **plus the four-term relation**". The four-term forcing was never derived or cited; `gamma4 = −mu1234` (leading term) and `beta4 = gamma4 + mu1234` are design choices (assemble.py:72-88). Consequently β₄=0/γ₄=−1 are unverified against any published m=4 computation — nothing external confirms them, even for E₄.

#### Minor (Nice to Have)

6. assemble.py:17-28: the m=3 "TYPO NOTE" is vacuous — lk is antisymmetric and the weights are squared, so `(3,1)²(3,2)² = (2,3)²(3,1)²` identically; the source formula as written equals the "corrected" one. Reassuring for correctness (m3_invariant *is* the source formula), but the long correction narrative misleads.
7. cli.py:53-62: `_pending_or_value` maps `TypeError` → "module pending" — a future signature change in `assemble` would be silently masked as a pending parallel module. Post-merge, the whole lazy-import/PENDING/`_P4_MODULE` fallback chain (cli.py:65-84, assemble.py:107-110, 219-230) is dead defensiveness; simplify.
8. README_M4.md:43-44 documents the call as `beta4(sublink_data, P4=P4)` but the kwarg is `P4fn=` — the exact mismatch that already caused a silent n/a during development.
9. poly.py:1 self-labels "Valued-layer" while P3/P4 are formal polynomial encodings (P4 even composes P3 — layer-2 by METHODOLOGY.md). Layer labels should match the method.
10. test_cli.py:42-53 asserts only `|mu| == 1`, which cannot distinguish computation from a constant; an input-sensitivity test (different braid ⇒ different/same mu) would have caught issue 1.

### Recommendations

- Research the Gap-C contradiction (prescribed disjoint-pair terms vs one-term vanishing) and the four-term forcing of the Gap-B weights against the actual literature (Melikhov / the m=3 source's provenance), and record both in `gaps/` before accepting P4/β₄/γ₄ as correct. This is exactly the METHODOLOGY.md traceability loop this project is built around.
- Restructure the CLI output so every line is a computation on the input, with ground-truth anchors living in tests/gates (where `gates.py` already has the right pattern).
- Pick an honest demo path: either close G3's "spatial braid realization of E₄" so `mu_bar(link, 0,1,2,3)` returns ±1 on a real braid, or label the current fixture's report as trivial (μ̄ = 0).

### Assessment

**Ready to merge?** No

**Reasoning:** The deliverable's headline invariant is a constant from a different link printed as if computed from the input (the input's true value is 0 by the project's own calculator and gap file), and the central P4 formula replaces the prescribed pentagon construction with an unsourced ansatz that its own gates provably cannot pin. The m=3 anchor, E₄ longitude machinery, and honest `mu_bar` calculator are solid — the correctness story built on top of them is not yet real.

1. **mu_bar_1234=1 verified against genuine E4 ground truth?** Partially — it is a genuine Lemma-C.3 computation (not an echoed fixture), but it is input-independent: the CLI prints 1 even for the unlink, and the shipped example's actual μ̄₁₂₃₄ is 0 (verified via the repo's own `mu_bar`).
2. **beta4=0, gamma4=-1 correct per sourced theory?** Unclear — not tuned, but they are arithmetic propagation of the constant μ through a self-described "free design" assembly whose weights and sign conventions have no citation, and they are verified against no published m=4 values.
3. **P4 deviation (cyclic-triangle sum vs pentagon K4) sourced and gated?** No — no gaps/ record, `triangulations_pentagon` is dead code, the gates pass trivially/by-construction and provably do not determine P4, and Gate 3 as implemented even contradicts the prescription's own disjoint-pair terms.
