# Subagent report `ses_fba5525bdffe76xbxHZijcZcro`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fc11f3d01ffe4Fy6kG1J7I42e6`
- title: Final whole-branch review (@general subagent)
- started: 2026-08-28T00:00:20Z
- messages: 20
- tokens in/out/reasoning: 220466/33654/0

---

All checks complete. Composing the final review.

---

# Final Whole-Branch Review: c9dd864..d3b1f5c (m=4 correct-calculation recovery)

**Verification results (all re-run by me):** `pytest -q` → 64 passed, 2 xfailed (base c9dd864: 60+1; the 2 xfails are the designed pinning probe + a pre-existing G2/G4 Whitehead xfail); `ruff` clean; `brunnian4.json` → `mu_bar_1234 = 0`, exit 0; `[1,1]` → Habegger–Lin refusal, exit 1. Edge probes: braid `[5]`/`[0]`/`["x"]`/`[1.5]` → clean `error:` messages, exit 1; no-args → exit 2.

### Strengths

- **The Critical-1 fix is real and total.** `negar_m4/cli.py:75` computes `mu_bar(link, 0, 1, 2, 3)`; the lazy-import/PENDING machinery (`_pending_or_value`, `n/a` lines) is deleted, not merely bypassed; the refusal path (`milnor.py:48-53` veto → `main` → exit 1) works live; every exit-code claim in README_M4.md:21-26 was reproduced, including "valued-stage incomputability" (KeyError on missing sublink data → exit 1, not a fabricated 0).
- **The probe is sound as landed.** `tests/test_audit_gauge_probes.py` — strict xfail with empty `P4_PINNING_FIXTURES`, plus the nonzero-gauge coverage assertion; the P3 positive control's values are genuinely hand-derived from the sourced formula (I re-derived 3/4 and 7/2 myself); the FM5 claim behind the xfail is true (I re-ran `/tmp/opencode/forensics/verify_fm2_fm5.py`: `P4 + k·∏lks` passes all 3 gates for k ∈ {0,1,−7,1000}).
- **The verdict documents are the real thing.** I spot-checked far more than the required 3–5 quotes, all verbatim: synthesis prescription + Gap-B "not free parameters" (Ghys_Promenade_M4_Synthesis_EN.md:51, :45), `poly.py:51-59` false "exactly as prescribed" docstring, `test_p4_gates.py:70-80`, Ghys book scratch (gather-r2/ghys.txt:10357, 15478, 15504, 10410 — locators match), Kravtseva §3 (scratch 405–410, mangles as described), Mellor Prop. 2 + the PostScript-only `\item 4-term(a)/(b)` in the actual `mubar123.tex`, Melikhov p.11 γ-definition + freedom Remark, Akhmet'ev 2014 eq. 17/18/19 including the **duplicated term** (the "cyclic typo" is genuinely in the published text) and "non-trivial examples for k ≥ 4 are unknown".
- **§E was independently re-verified by me, numerically and exactly**: perturbed weights `w + ∏lks` leave gamma4 unchanged on zero-lk (−3) and detached inputs but shift the rich fixture from −18053/3 to −20633/3 — the audit's numbers are not invented.
- **Stop-condition integrity is airtight.** The whole branch touches only `cli.py`, two test files, and six docs; `poly.py`/`assemble.py`/`test_p4_gates.py` are byte-identical to base; fixture tables empty; no `tests/test_pinning_gates.py` exists; §Q3.7 is pseudocode with named placeholders only. Suite delta is exactly the designed one (+4 passed, +1 strict xfail; no tests removed; `test_build_report_pinned_lines` was properly strengthened, not deleted).
- **Truth-up matches.** GAP_INDEX G8a/G8b/G8c rows, status line, and BACKLOG B9/B10/B11 rows correspond exactly to the §Q1/§Q2/§Q3 verdicts and §Q3.6 consequence; the dangling `G8_P3_anchor.md` reference is reconciled (only the explanatory withdrawal mention remains).
- The postmortem's timeline arithmetic is exact (16:34:43Z→17:58:45 = 84m02s; 18:09:10→17:58:45 next day = 23h49m35s), and its honest handling of the non-retrievable memory `85b38d1d` (recorded as uncorroborated rather than repeated) is exemplary.

### Issues

#### Critical (Must Fix)
None. I could not falsify any claim the branch makes.

#### Important (Should Fix)
1. **README_M4.md:46-47 — β₄/γ₄ rows carry no G8-OPEN caveat.** The CLI now prints `beta4`/`gamma4` computed through `P4` and peel weights that this same branch proved unsourced and unpinned (G8 §Q1/§Q2, postmortem §E, FM5). The README's Source column honestly names only internal code and makes no false claim — but a user reading `beta4 = 0` has no signal that the formula behind it is uncertified, and only BACKLOG/GAP_INDEX (not user-facing docs) say so. This is the FM3 "green wall" presentation pattern the recovery was chartered to kill. It is nominally locked-Task-10 scope, but Task 10 is blocked indefinitely on a paywalled decider, so the caveat should not wait. **Fix:** one sentence under "Report lines" (e.g. "β₄/γ₄ run through the in-repo P4 and peel weights — unsourced and unpinned, G8 OPEN (gaps/G8_p4_gapC_reopened.md); values are provisional"), optionally an OPEN row in the gates table.
2. **gaps/G8_p4_gapC_reopened.md §Q1/§Q2 Method — the tool-substitution record required by the plan is missing** (ledger T3). The plan's Execution Notes make recording the OOMOL/Qdrant → fallback switch binding ("record the tool switch in the gap doc"), and Task 3 Step 2 prescribed exact Qdrant queries with saved hits+scores. The Method paragraphs name gather passes R1/R2/R3 and scratch dirs but never state whether Qdrant was used, down, or skipped; no hit lists appear. Since the branch's deliverable *is* the research record, this one-paragraph gap matters. **Fix:** add a short paragraph stating the actual tool order and Qdrant's status. (No verdict changes — both positive counter-evidence items and all silence findings are tool-independent.)

#### Minor (Nice to Have)
1. **gaps/G8_p4_gapC_reopened.md Q3.3 degree table** — the gauge row lists per-variable degree "6"; `∏(six lks)` has per-variable degree **1** (six distinct variables, each once). No consequence (1 ≤ 13), but Task 9 re-derives this table from the sourced formula and shouldn't inherit a wrong number.
2. **negar_m4/assemble.py:107-110, 219-230, docstring :90-93 — dead FM4-family degradation path remains**: the defensive `try: from .poly import P4 except: _P4_MODULE = None` and `_p4_part`'s terminal `else 0` ("module pending", "being added in parallel"). Unreachable in practice (P4 is in-tree; the CLI passes `P4fn=P4`), and documented as pre-fix evidence — but it is exactly the silent-degradation pattern postmortem rule 3 and memory `2725d479` forbid, and the stale "parallel task" language misleads future maintainers. Delete in Task 8's rework, or now (semantics-preserving).
3. **README_M4.md:76** — the "P3 formula" gates-table Source cell ends with a dangling "; gaps/"; name the gap file or drop it.
4. **Task 11 sequencing note** (not a defect): no Nowledge Mem G8-verdicts/FM-rules memory exists yet (searched). Per the plan this archival follows this review; it must not be forgotten at handback.

### Deferred-minors triage
- **T1** (locator off-by-one, missing hunk headers, /tmp script, retrieval dates on repo quotes): **leave-deferred** — FM2/FM5 numeric core is now embedded in postmortem §F (self-contained), the /tmp script still exists and passes, and every wrong turn is independently re-checkable via `git show` (I did all four).
- **T2** (D.1 elided fixtures; 2 uncited gate notes): **leave-deferred** — the no-op claim is trivially checkable (squared antisymmetry); the 2 gate-note gaps are honestly recorded as violations in audit §A. Fold into B6/Phase-C hygiene.
- **T3** (E6 titles-only; Qdrant substitution undisclosed; cited-not-quoted test_p4_gates; E3 mangle caveat): **fix-before-handback — only the Qdrant/tool-switch disclosure** (it is a plan-mandated record; see Important #2). The rest: leave-deferred (negative sweeps are honestly labeled; the Gate-3 paraphrase is accurate — I checked).
- **T4** (W4 gloss, W3 locator, Mellor .tex in /tmp only, W6 by-reference): **leave-deferred** — the gap doc is self-contained per its own rule (verbatim quotes in-file); /tmp loss is recoverable from public arXiv. Optionally copy `mubar123.tex` under `research_payloads/` for durability.
- **T5** (two-table ambiguity; Gate 5 deferred `_rich_data`; Gate 2 decorative k): **fix-before-handback — only the two-table ambiguity**, with one line in §Q3.7 ("Task 9 must import `P4_PINNING_FIXTURES` from `tests/test_audit_gauge_probes.py` — or assert equality — since the audit probe's flip is the acceptance test"). Real foot-gun: filling only the new `tests/test_pinning_gates.py` table would leave the acceptance probe xfailing (suite still green-looking). The other two: leave-deferred (cosmetic).
- **T6** (GAP_INDEX legend "methodology FILLED"; B11 G8c tie-in): **leave-deferred** — G8c's status is carried in the G8 block and status line; B11 already points at §Q3.6.

### Assessment

**Ready to hand back? With fixes** (the two one-paragraph Important edits + the one-line T5 spec clarification; all documentation-only, none touching locked math).

**Reasoning:** Every substantive claim of the branch — input-derived CLI with correct refusals and exit codes, verbatim quotations, FM1–FM5 verdicts, the §E gauge extension, the INCONCLUSIVE verdicts and their locks, the empty-fixture probe, and the truth-up — checked out under independent re-execution, and the stop-condition was honored to the letter (zero guessed math, zero residue of Tasks 7–10). What remains are two honesty-of-presentation gaps in exactly the register this recovery exists to close (user-facing β₄/γ₄ caveat; the plan-mandated research-tool record), each a minutes-long doc edit that should land before handoff rather than wait on a paywalled decider.

1. **mu_bar_1234 computed from input everywhere, refusal path correct? Yes.** `cli.py:75` (`mu_bar(link, 0, 1, 2, 3)`); constant path deleted at `a7278e1` (diff removes `mu_bar_milnor_link_E` import and all PENDING machinery); veto at `milnor.py:48-53` → live refusal exit 1; guards `tests/test_cli.py:72-78, 81-86, 89-93`; edge inputs all exit 1 with clean errors. Sole residual — no known accepted input with μ̄₁₂₃₄ ≠ 0 — is disclosed in audit §C.
2. **All three G8 verdicts follow mechanically from cited evidence? Yes.** §Q1/§Q2 apply their decision trees to documented silence (no passage → no claim), correctly decline to upgrade silence into "free", and correctly withhold fixture values; §Q3's theorem instances and arithmetic (14⁶ = 7,529,536; DLSZ ≥ 1/14; 0.31/0.93 probabilities) all recompute. Spot-checked quotes (~10) were verbatim against local files and preserved raw fetches.
3. **Any guessed math landed despite the locks? No.** Only `cli.py` + tests + docs changed; `poly.py`/`assemble.py`/`test_p4_gates.py` byte-identical to base; `P4_PINNING_FIXTURES = {}`; pinning-gate spec exists only as doc pseudocode with `HAND_COMPUTED_FROM_SOURCED_FORMULA` placeholders; suite delta is exactly +4 passed / +1 designed strict-xfail.
