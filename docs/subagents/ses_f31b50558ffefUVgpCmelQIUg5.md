# Subagent report `ses_f31b50558ffefUVgpCmelQIUg5`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: Extractor #43 next goal hunt (@general subagent)
- started: 2026-09-23T12:43:35Z
- messages: 46
- tokens in/out/reasoning: 303706/47983/154

---

Cleanup verified: git back to the exact 96-entry baseline, probe deleted, no artifacts. Here is the deliverable.

---

### Goal N — Trailing-space apostrophes/quotes must keep the learner's exact source text (the Goal-39 glue over-glues `'\s`-after and `"\s`-after)

- **Status:** OPEN
- **Extractor slice:** `CanonicalDialogue::mergeAtomsIntoString` (app/Models/CanonicalDialogue.php:188-189) — the Goal-39 glue puts `'` AND `"` in *both* `noSpaceBefore` and `noSpaceAfter`, so any apostrophe/quote the real source had **a space after** gets glued onto the following word. Both atomizers destroy the adjacency before atoms exist (AtomizerService.php:88-93, CanonicalBuilder.php:56-60: `preg_replace` pads + `preg_split('/\s+/')`), so the atom sequence for a glued contraction (`don|'|t`) and a possessive-with-space (`parents|'|idea`) is **byte-identical** — no reconstruction-only heuristic can satisfy both; the space must be captured at ingestion while the raw cue is still whole.
- **Verbatim slice:** §9 exact bilingual text contract — Goal 39's own mechanism note (app/Models/CanonicalDialogue.php:182-187) states gluing "yields exactly the English the learner read in the source file"; that is false for every `'\s`-after and `"\s`-after case. Goal 40 explicitly re-listed the result of this glue (`"parents' idea"`) as a documented follow-up for *lookup* only (RealRunWordLookupHonestyTest.php:135-143) — it never addressed the display corruption itself.
- **Success criteria:** For every packaged real fixture, the player `text_a`/`text_b` and the Step-6 export SRT of a dialogue whose source word had `'`/`"` followed by whitespace must reproduce that whitespace byte-for-byte — `This was my parents' idea.` (not `parents'idea`), `Guessin' the apple` (not `Guessin'the apple`), `I sent her a "thank you."` (not `a"thank you."`) — while contractions (`don't`, `I'm`) still glue.
- **Fix hint:** thread ingestion-captured per-atom `space_after` for `'`/`"` into `mergeAtomsIntoString` (e.g. on `dialogue_punctuation_sequence` or a `canonical_dialogues` JSON column): the symbol always glues LEFT, but glues RIGHT only when the source had no whitespace.

## EVIDENCE (extractor #43)

**Probe (deleted after run, repo verified unchanged):** `tests/Scratch/Extractor43ProbeTest.php`, built the real chain exactly like the prior RealRun suites (Step1Ingestion en+fa → Step2L1Truth → AnalysisService with the bundled tests/Feature/en.srt,fa.srt), asserted reconstruction equality for the three real source lines.

**Result: RED on the real chain.**
- `en.srt` cue 176 → reconstructs **`This was my parents'idea.`** (expected `This was my parents' idea.`) — probe assertion failed with the actual text.
- Cue 654 → `Guessin' the apple` becomes `Guessin'the apple`; cue 524 → `I sent her a "thank you."` becomes `I sent her a"thank you."`. Exactly **3 of the bundled 491-line en fixture's real dialogue lines are corrupted** (footprint assert: `3`).
- 224 real dialogue lines carry `'`/`"`; the apostrophe/quote *without* a following space (`I'm`, `don't`, doubles inside `"At least..."`) reconstructs correctly — so this is strictly the trailing-space residual of Goal 39, not a regression of it (control assertion held).
- Additional finding from the same mechanism, recorded for the main agent (NOT picked — secondary surface): the parallel tokenizer `PlayerViewer::dialogueTokens` (app/Livewire/Player/PlayerViewer.php:1027-1028) still uses the pre-G39 glue, so **all 224** `'`/`"` lines fail unit-authoring's token equality check (`resolveWordSpanForLine` → "امکان تشخیص واژههای انتخابشده وجود ندارد").

**Weighing against the other candidates:** (i) multi-atom lookup dead-end — explicitly deferred by Goal 40's own header as a documented follow-up, and its fix would itself be distorted by this bug (`parents'idea` is one broken span); (iii) nav dead-end — already confirmed by #41/#42 and weakest on the real-chain criterion; (iv) authoring tokenizer mismatch — a niche secondary surface, and a candidate fix surfaces it separately. Candidate (ii) is the only one corrupting the primary artifact the learner reads, contradicting a closed goal's own contract with a discrete 3-line footprint on the bundled fixture.

**Cleanup confirmation:** probe removed, `tests/Scratch/` removed, Livewire testing-tmp uploads from the runs removed; `git status --short` shows the same 96 pre-existing entries as the untouched baseline (no new/modified/deleted/untracked files, no `docs/verbatim-goals.md` changes).
