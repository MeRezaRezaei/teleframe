# Subagent report `ses_f38a27f41ffeyClS5CZlt2Kvgw`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b1ee283ffeojGnpb9gM0ghMK`
- title: Extract user directives from code/docs (@general subagent)
- started: 2026-09-22T04:26:28Z
- messages: 13
- tokens in/out/reasoning: 101405/6926/0

---

All reads complete. Here is the extraction.

## Structured extraction (directives, gaps, markers, plans, archive)

**Standing rules / red lines / methodology (file:line — demand)**
1. `AGENTS.md:14-22` — "when code breaks... map the failing function name to its math semantic... Never patch blindly — research the source first" + "Every fix must trace to a retrieved, cited source written into gaps/<GAP>.md before implementation. No guessing" — gap-before-code, no trial-and-error.
2. `AGENTS.md:17-20` — research priority: OOMOL scientific semantic search (PRIMARY), Firecrawl (SECONDARY, working), SearXNG (blocked fallback), Context7 (dep API docs).
3. `AGENTS.md:6-13` + `METHODOLOGY.md:24-50` — every function name = semantic label; code in 3 layers: pure formal (1:1, no composition) / composed formal (named theorems) / valued pipeline.
4. `METHODOLOGY.md:52-72` — traceability rule: break → function name → math semantic → information gap → paper/section.
5. `METHODOLOGY.md:96-105` — workflow: build L1→L2→L3; RED gate → read name → research → record in gaps/ → implement; solved = pipeline reproduces published ground-truth gates + bijective math↔code trace.
6. `METHODOLOGY.md:115-116` — "The remaining RED gates (BACKLOG B1/B2/B3) are exactly where the code-break→math-gap loop must now be exercised" (note: B1/B3 now marked done; RED survives as the 2 xfails).
7. `CONTINUATION.md:82-86` — methodology reminder + "When the suite is RED, map the failing function name to its math semantic."
8. `BACKLOG.md:3-5` — TDD strictly RED→GREEN→commit per task; every math constant cites a source; gates from published values only, no manual computation.
9. `POSTMORTEM §Preventive rules 1-5` (gaps/POSTMORTEM...:309-340) — sourced-passage DONE rule; negative control in every gate suite; pinned interfaces for parallel dispatch; input-independence property test; contradiction = automatic STOP + escalation.
10. `recovery plan:20-27` — no guessing; citation format (source+quote+locator+date); baseline 63 passed/1 xfailed history; report-honesty rule; stop condition (inconclusive ⇒ mark OPEN, escalate to Negar).

**Purpose / caveats**
11. `README.md:3-17` — pipeline braid closure→spherogram crossings→Wirtinger longitudes→Magnus→μ̄; G1 closed by construction (spherogram).
12. `README_M4.md:52-56` — "β₄/γ₄ are computed through the in-repo P₄ polynomial and Gap-B peel weights, which are currently UNSOURCED and UNPINNED (G8 OPEN)"; values provisional until G8 decider.
13. `README_M4.md:58-72` — honesty fix → mu_bar_1234 computed from input, never an E₄ anchor constant.

**Backlog (BACKLOG.md)**
14. B1/B2/B3 done (lines 25-32); B4, B5, B6, B7-done, B8-done (lines 37-49); **B9 REOPENED/OPEN** (53-59): P₄ associahedron + 3 gates — implemented P4 UNSOURCED + UNPINNED (gauge family FM5); awaiting Akhmet'ev 2021 (paywalled) → gaps/G8 §Q1. **B10 REOPENED/OPEN** (60-65): Gap-B peel weights w_t/w_p unattested, gauge hole (§E); ← §Q2. **B11 REOPENED/OPEN** (66-71): CLI honesty fix landed but demo value limited until B9/B10 close. Debt/hygiene: LSP stale errors; remove scripts_embed/ ss_*.json; CI pytest-green-before-push (73-76).

**Gap register (gaps/)**
15. `GAP_INDEX.md:5-8` — **G1**: status FILLING → file `gaps/G1_braid_crossing_convention.md` (stale; README says closed by spherogram; file absent).
16. **G2/G4** — G2_G4_whitehead_worked_example.md FILLED (series-level); G4 PARTIALLY FILLED; decisive Q: "what word is β_k?" — `CONTINUATION.md:28-38`: Ψ_m(j)=Υ(x_j)⁻¹·B_N^{−ε_N}·𝒞(α_N)·B_N^{ε_N}; "Everything except 'what word is β_k?' is implemented and correct."
17. `G3_ground_truth_braids.md:3-12` — **G3 CLOSED** at longitude level (E_m Lemma C.3, |μ̄₁₂₃₄(E₄)|=1); "A spatial braid realization of E₄ remains open (optional)".
18. `G7_kontsevich_grading.md:53-55` — **G7 FILLED**; "grading-independence gate TODO with P₄ layer."
19. `GAP_INDEX.md:39-68` + `G8_p4_gapC_reopened.md` — **G8a OPEN (INCONCLUSIVE, 2026-08-28)**: no sourced P4 (Vertex: "**STOP. Tasks 7–8 do not unlock.**"); **G8b OPEN (INCONCLUSIVE)**: weights unattested ("**STOP. Task 8 stays LOCKED.**"); G8c methodology FILLED / fixture values LOCKED (placeholders HAND_COMPUTED_FROM_SOURCED_FORMULA). §Q4 (2026-09-21): m=3 anchor CORRECTED (P=P1+R, author refutes own conjecture, next step = m=5); "no P4 exists in this programme."
20. Escalation note for Negar (G8:376-393, 1525-1543) — user must supply Akhmet'ev 2021 JGP full text / 2022 M5 / 2002 μ-paper, or mathematics-team derivation; "m=4 P4 has no source... proceed with forced weights = NO."

**Unfinished-state markers (run results)**
21. pytest: **64 passed, 2 xfailed, 0 failed** (in 1.55s). ruff check negar_m4 tests: **All checks passed**.
22. XFAILs: `tests/test_audit_gauge_probes.py::test_p4_pinning_fixtures_pin_the_formula` (strict xfail = recorded verdict "P4 unpinned", G8 open) and `tests/test_diagram.py::test_preferred_longitude_verbatim_whitehead` (G2 braid-path residue; CONTINUATION.md:71-72 lists it to flip). CONTINUATION's other listed xfail `test_milnor.py::test_whitehead_repeated_index_published_relation` is now GREEN.

**Plans / handoffs**
23. `docs/superpowers/plans/2026-08-22-m4-topological-invariant-research.md` — literature-sweep plan; all `- [ ]` (0 done); superseded.
24. `docs/superpowers/plans/2026-08-25-p4-kontsevich-implementation.md` — implement μ̄₁₂₃₄/β₄/γ₄ + P₄ pentagon; all `- [ ]`; was the wrong-turn plan (Tasks 1-6); superseded by postmortem.
25. `docs/superpowers/plans/2026-08-26-m4-correct-calculation-recovery.md` — 3-phase (Forensics done→postmortem+audit; Research B: Tasks 3-5 & 6 done via G8 verdicts; C-phase Tasks 7-11 remain LOCKED because verdicts INCONCLUSIVE; "If every B verdict is inconclusive: the plan still completes" — postmortem+audit+gap docs+escalation IS the deliverable).
26. `.superpowers/sdd/` — EMPTY (only `.gitignore`); brief/report files not present here.
27. `.superpowers/spike-book/B1-m3-to-m4.md` — verdict: hypothesis "NOT IN THE BOOK" (Ghys has no finite-type link invariants, no P-polynomial from associahedron; 1T/4T are knot-chord-algebra only; book supplies only lk / ultrametric linking-matrix machinery).
28. `.superpowers/spike-book/B2-e4-conway.md` — no Conway/skein/Milnor/E_m in Ghys; supplies Alexander-module path, pure-braid operad lk maps, realizability algorithms; no E₄ witness.
29. `.superpowers/spike-book/L1-conway-milnor.md` — **YES**: sourced m=4 path via Meilhan–Yasuhara fusion formula (μ̄₁₂₃₄ = (1/48)Σ_J(−1)^|J|∇'''_{L_J}(0)), Polyak μ-skein recursion, Levine/Masbaum–Vaintrob determinantal c₇/c₉; corrects "∇''(0)=Sato-Levine" and "c₄=μ₁₂₃" (actual c₄=(μ₁₂₃)², z³-coefficient); "β₄/γ₄" no literature match.

**document_archive/ (naming: `<Topic>_<Detail>_<Lang>.{md,pdf}`; EN/RU pairs; theory underpins)**
30. PDFs: Kravtseva_Calculation_Of_Link_Invariants_{EN,RU}.pdf (m=3 M-formula anchor), Kravtseva_Diploma_Link_Invariants_{EN,RU}.pdf, Lectures_2025_Formal_Summation_{EN,RU}.pdf, Milnor_Computation_Basis_EN.md, Negar_Book_New.pdf (Ghys "A Singular Mathematical Promenade"), plus heuristic/action docs: Ghys_Promenade_M4_Synthesis_EN.md (Gap B/C prescriptions), Mathematician_Action_Plan_M4_Invariants_EN.md, synthesized_knowledge.md, Algorithmic_Math_Abstraction_Mapping_EN.md, Analysis_4Component_Link_Gaps_EN.md, Self_Invalidation_M4_Scaling_EN.md, Hypothesis_Topological_Scaling_Collapse_EN.md, Raw_Math_Research_Abstracts.md.

---

## Report back

**Top user-derived directives (8)**
1. Never guess / no trial-and-error; every fix traces to a retrieved, cited source recorded in `gaps/<GAP>.md` before implementation (AGENTS.md:20-22; METHODOLOGY.md:93-94).
2. Map every RED gate to its function name's math semantic → information gap → paper/section to research (AGENTS.md:14-16; METHODOLOGY.md:59-72).
3. Three-layer semantic code (pure/composed/valued); every function name a math label (AGENTS.md:6-13; METHODOLOGY.md:24-50).
4. Research tool order: OOMOL → Firecrawl → SearXNG(blocked) → Context7 (AGENTS.md:17-20).
5. TDD strictly; gates from published values only (BACKLOG.md:3-5); sourced-passage DONE rule + negative controls + input-independence + contradiction=STOP+escalation (postmortem preventive rules 1-5).
6. Stop condition: INCONCLUSIVE ⇒ mark backlog OPEN and escalate to Negar, never implement a guess (recovery plan:25; G8 verdicts).
7. Report honesty: every CLI line computed from input; anchors live only in gates/tests (recovery plan:24; README_M4.md:58-72).
8. Current open action: research §4 definition of β_k and §6.1 equality (7) literally via pdftotext of magnus_embedding.pdf before any G2 fix (CONTINUATION.md:49-60).

**Decisive open questions (6)**
1. G2: what word is β_k / B_k in eq (3)? (CONTINUATION.md:28-38; G4 PATH TO CLOSURE) — blocks arbitrary-braid repeated-index μ̄.
2. G8a: which P4 — Candidates A/B, or none? Decider: Akhmet'ev 2021 JGP full text (paywalled).
3. G8b: are m=4 peel weights forced or free? (same decider; §Q2).
4. G8c: pinning fixtures LOCKED as placeholders until formula+weights sourced (Task 9).
5. G3: spatial braid realization of E₄ (optional; only if BraidLink gate needed).
6. G7: grading-independence gate still TODO with the P₄ layer.

**Test/lint status**: 64 passed, 2 xfailed, 0 failed; ruff clean. Xfailed node ids: `tests/test_audit_gauge_probes.py::test_p4_pinning_fixtures_pin_the_formula`; `tests/test_diagram.py::test_preferred_longitude_verbatim_whitehead`.

**User instructions not captured elsewhere**: gaps/G8_p4_gapC_reopened.md's "Escalation note for Negar" (lines 376-393 and refreshed 1525-1543) — direct asks the user must fulfill (fetch Akhmet'ev 2021/2022/2002 papers, or authorize mathematics-team derivation); this is the only actionable user-owned dependency. Also `CONTINUATION.md:49-60` holds the concrete next research command not reproduced in BACKLOG/AGENTS.
