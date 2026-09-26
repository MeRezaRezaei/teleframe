# Subagent report `ses_f2e2953d5ffeViK9jMMcC3xzok`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b1ee283ffeojGnpb9gM0ghMK`
- title: Audit A1: derivation independence (@general subagent)
- started: 2026-09-24T05:15:02Z
- messages: 20
- tokens in/out/reasoning: 84533/15057/0

---

## 1. Dependency matrix (A vs B)

**A = fusion** (`negar_m4/m4fusion.py:227 mu_bar_1234_fusion`) calls, exclusively: `subsequences_of_four` → `fusion_of_components`/`FusedKnot.representative` → `fusion_knot_of_subsequence` → `trivialize_complement_of_subsequence` + `cyclic_shift_fusion_braid`; then `P0prime` = `homflypt.lowest_coefficient_at_one_third_derivative` → `homflypt_polynomial` → `_skein_coefficients` (L-P-T résolving tree) → `_first_encounter_walk`, `_closure_component_count`, `_unlink_coefficients`, `_reduce_word`; then `lowest_z_coefficient`, `taylor_derivative_at_one`; assembly `−1/48·Σ`. Gate: `validate_boundary` (uses `mu_bar` → over+under `longitude_group_element`, linking). Input: rubberband word hardcoded identically in `tests/test_m4_fusion_real.py:57`, `tests/test_g11_longitude_convention.py:41`, `examples/brunnian4.json`; sourced to `gaps/G3_ground_truth_braids.md:96`.

**B = Magnus walk** (`negar_m4/longitude.py:185 under_only_longitude_psi_kn_convention`) calls, exclusively: `under_only_longitude_psi` → `series.psi_series_walk` → `S, smul, sinv, commutator_series`, `component_of_strand`, `link.crossings`, `link.permutation`; then entrywise scale by **hand-written constant** `_KN_C1_FIRST_INVARIANT_ALIGNMENT = {3:1, 4:−1}`.

**Shared:** only `BraidLink` word model + `diagram.braid_crossings` semantics + the same input word. A's value reads the braid *word* (letters/signs/positions) directly; B reads *crossings*. A's HOMFLYPT never touches the walk; B never touches HOMFLYPT. No shared value-computing function.

## 2. Discrimination outputs (venv, 2026-09-24)

```
28 passed, 1 xfailed            # cyclic_family+milnor+m4_fusion_real+g11
34 passed, 1 warning            # homflypt+series+m4fusion
fusion rubberband (A): 1
kn-aligned walk rubberband (B): 1          # raw under-only walk: -1
cyclic family (walk path): {1122: 1, 1212: -2, 2121: -2, 2211: 1}
E3 (Borromean anchor): +1   E4 ground truth: +1     # mu_bar_milnor_link_E
fusion unlink: 0 ;  P0''' terms: 15×0, full J=(1234) → −48 ; signed total → 1
```
The cyclic family **is** the same `psi_series_walk` as B — non-constant {+1,−2,−2,+1} rules out a constant-output bug in the walk. A-side is 3rd-derivative-discriminating (unknot 0, trefoil −24, fused −48). **E-reader gives +1 for both E3 and E4** — it cannot confirm the m=3−/−m=4+ sign split.

## 3. Could one bug fake both?

No single *shared code* makes both wrong: the shared layer (word→closure, crossing signs) is exonerated by cross-link discrimination. The real correlated risk is **`_KN_C1_FIRST_INVARIANT_ALIGNMENT` (longitude.py:23)**: B measures **−1** and returns **+1 = −1 × (hand-entered −1)**. That constant was pinned (gaps/G13, 2026-09-23) *after* A already read +1, citing K-N C.1 — a shared research-session **decision**, not a shared bug. A straight misread of the C.1 prefactor collapses B to −1.

## 4. Verdict

Magnitude |1|: independent-ish (~7/10, three mechanisms). **Sign +1: only ~3/10 independent** — A computes it; B's sign is a fitted convention constant. Machinery independence is real; conclusion independence is partly engineered. Since 15/16 fusion terms vanish, A itself rests entirely on one 23-crossing fused knot's HOMFLYPT with no internal redundancy.

**Best experiment:** compute the single fused knot `[1,1,2,2,−1,−1,−2,−2,3,3,2,2,1,1,−2,−2,−1,−1,−3,−3,−3,−2,−1]` on 4 strands with an **out-of-repo** HOMFLYPT (Snappy/SageMath/`knots`, not in venv) and confirm P₀'''=−48 — or obtain any *externally published* μ̄₁₂₃₄ for the rubberband/mirror.

## 5. Confidence

~60% that the claim **"+1, independently verified"** holds as stated; the magnitude is sound, the sign rests on the C.1 reading being correct.
