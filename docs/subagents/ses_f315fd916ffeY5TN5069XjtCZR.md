# Subagent report `ses_f315fd916ffeY5TN5069XjtCZR`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b1ee283ffeojGnpb9gM0ghMK`
- title: W6: G11 longitude convention conversion (@general subagent)
- started: 2026-09-23T14:16:37Z
- messages: 70
- tokens in/out/reasoning: 601570/61490/24076

---

G11 work complete. Summary of what was done and the honest result:

**Research-gate (written first, as required):** `gaps/G11_longitude_kn_convention.md` — K-N §4 longitude formula + Thm 4.1's ℬ-construction + Lemma C.3 quoted with locators (`.firecrawl/kn170907335.md:196–257, 781–825`), retrieval date 2026-09-23, α^{±ε} sign discrepancy recorded.

**Diagnosis:** repeated-index `mu_bar` → `longitude_group_element` (over+under, a labeled G10 deviation); E₄ path → `milnor_link_longitude` (untouched). The rubberband Magnus 0 is an artifact: the over+under bare-letter word freely reduces to `()`.

**Measurements (probes in /tmp/opencode):** under-only word lifts give **17** (`b_product`) / **30** (verbatim) and *break the pinned Borromean cyclic anchor* (−3 / −6); multi-pass word-level lifts explode. Only the gauge-correct series walk (`psi_series_walk`) passes all pinned anchors and reads **−1** on the rubberband (mono (1,2,3,4)).

**Honest conclusion:** the conversion cannot land on +1. Fusion = **+1**, gauge-correct under-only Magnus = **−1** — magnitudes agree (|+1|=|−1|), signs differ, and no published rubberband pin exists to settle the convention. Per the honesty clause, no forcing: the strict xfail stays with the precise G11 reason.

**Implemented:** `longitude_group_element` docstring flags the deviation + cites G11; new `under_only_longitude_psi` semantic label exposes the gauge-correct K-N under-only construction; new `tests/test_g11_longitude_convention.py` pins the honest disagreement matrix; `test_longitude.py` regression now documents b_product's G10 1-vs-0 to its root cause (single-pass, no closure transport) with the walk restoring cyclic symmetry.

**Verified:** `106 passed, 3 xfailed` (rubberband equality w/ updated reason, E₄ xfail untouched, G8 probes), ruff clean. E₄ path proven unbroken: `mu_bar_milnor_link_E((0,1,2,3)) == 1`, `((0,1,2)) == 1`; `validate_boundary(rubberband) == True` (triples still 0). No changes to `milnor.py`, `m4fusion.py`, `homflypt.py`, `series.py`, or non-writable anchor tests.
