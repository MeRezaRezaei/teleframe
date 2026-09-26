# Subagent report `ses_f2803f4deffe0NhmmbkVyokW1e`

- agent: `Code Reviewer`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2c9670aeffeQfqy2ozEEA0A2I`
- title: Audit M6 fusion code (@Code Reviewer subagent)
- started: 2026-09-25T09:53:34Z
- messages: 25
- tokens in/out/reasoning: 119633/4160/33463

---

Summary: Canonical scale-4/5/6 thresholds, `-1/3840`, `−3840 → +1`, and the 2119-term stub arithmetic are correct. Ruff is clean.

1. **MED — `negar_m4/m4fusion.py:120-135`** — `validate_boundary` checks `range(len(scale))`, not the labels in `scale`; a valid noncontiguous label set can be rejected or the wrong components checked. Fix: validate labels and use `tuple(label - 1 for label in scale)`.

2. **MED — `negar_m4/m4fusion.py:125-135`** — Validation stops at quintuples for every scale, while `mu_bar_fusion` accepts scale 7+ although the hypothesis then requires sextuples and higher. Fix: iterate through every required length or reject unsupported scales.

3. **LOW — `tests/test_m6_fusion_real.py:195-204`** — Only a nonzero triple is rejected; removing the new quadruple/quintuple branches would still pass the zero-input gates. Add mocked/synthetic nonzero quadruple and quintuple rejection tests; m5’s direct checks also sample only a few tuples (`tests/test_m5_fusion_real.py:169-172`).

4. **MED — `tests/test_m6_fusion_real.py:265-313`** — The “real” gate checks literal arithmetic only and never invokes the m6 evaluator. The independent result pin is skipped in clean checkouts (`.superpowers/` is ignored), while prefix/substring assertions accept incorrect values. Make artifact validation mandatory for release or add an opt-in integration test and parse exact fields.

5. **LOW — `tests/test_m6_fusion_real.py:131-138,245-254`** — Subsequence coverage checks counts/endpoints and compares against the function under test, so duplicate/omitted subsets can pass. Assert an independently generated exact ordered list.

6. **MED — `gaps/readiness_m6_calc.md:38-54,68-103`** — The record first says the 97-letter term used the P-T tree, then says no raw m6 P-T run occurred and the value came from `lean_target`. Rewrite the provenance to distinguish failed attempts from the actual computation.

7. **NIT — `tests/test_m5_fusion_real.py:142`** — Rename `test_35_of_36...` to `test_31_of_32...`.

8. **NIT — `negar_m4/m4fusion.py:111`** — Scale length 5 has five quadruple invariants, not ten.

No security issue found: the result path is fixed and read-only.

AUDIT DONE VERDICT=FAIL
