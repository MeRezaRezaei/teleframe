# Subagent report `ses_f32271ff6ffe4MHIibu2JPtaBS`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: Extract next goal #41 (@general subagent)
- started: 2026-09-23T10:38:57Z
- messages: 52
- tokens in/out/reasoning: 509715/35497/2133

---

All reconstruction paths confirmed. Probe removed, `git status` clean of scratch artifacts. Investigation complete.

## FINAL PROPOSAL — Goal 39

**Goal 39 — Real bilingual text must render contractions intact (`I'm`, `don't`, `it's`) instead of space-splitting the apostrophe (`I ' m`, `don ' t`) in the player and the export.**

**Verbatim slice** — §10 (bilingual glossary/word-pair surface): the player shows the L1-truth line as clickable word spans and Step-6 exports it; the sampled real line `I want names.` / natural English contain contracted forms. The atomic promise is *the exact bilingual text of the line* — a learner must read `I don't know`, not `I don ' t know`.

**Mechanism** (`file:line` + probe evidence):
- `app/Services/Core/AtomizerService.php:29` splits `'` and `"` into standalone punctuation atoms (identical regex in `CueAligner.php:16`, `CanonicalBuilder.php:22`), so the L1 word sequence for `I'm` is `[I]['][m]`.
- `app/Models/CanonicalDialogue.php:182-183` builds the display/export text in `mergeAtomsIntoString()`: `$noSpaceBefore = ['.','!','?',',',':',';','...',')',']','}']` and `$noSpaceAfter = ['(','[','{']`. Neither list contains `'` or `"`, so the apostrophe is joined with spaces on both sides.
- Every learner/export surface renders this directly: `PlayerTimelineService.php:287,303,312` (`reconstructFullText()` for `text_a`/`text_b`) and `ExportService.php:142-158` (Step-6 SRT bands A/B). `Sentence::fullText()` (Sentence.php:42-61) is word-only and naive — it is NOT the display path.
- **Probe (single, deleted, `git status` clean):** full real chain on the bundled `tests/Feature/en.srt` + `fa.srt` (Step1 ingest → both L1 truths → `AnalysisService::analyzeEpisode` → `ApplicationLayerService::BuildPlayableTrack` on en). Result: **237 of 237** en raw cues containing `'` (881 canonical en lines total) reconstruct with a space-split apostrophe:
  - `I ' m not sure`
  - `I don ' t know who they were, honest.`
  - `Pigsley ' s sister.`
  - `we aren ' t the ones`
  - Quotes equally broken: `"At least I'll have an imaginative death."` renders `" At least ... "`.

**Why masked** — every packaged player/grammar/export test handcrafts punctuation-free cues (`Hello`, `World`, `سلام`, `تَرم`); the real `en.srt` carries 237 apostrophe lines and 7 quote lines, so no suite ever asserted a contraction through `reconstructFullText()`. The atom/dictionary layers are "correct" (the apostrophe IS a stored atom); the breakage lives only in the display merge, which no unit test covers with real text.

**Success criteria** (real-fixture requirement):
1. Real chain on bundled `tests/Feature/en.srt` + `fa.srt`: after `BuildPlayableTrack(en)`, every en canonical dialogue `reconstructFullText()` has **zero** matches of `/\s'|'\s/` across all truths (today: 237 matches) and **zero** matches of `/"\s|\s"/`.
2. `reconstructFullText()` on cue `I don't know.` returns exactly `I don't know.`, and on `I'm going.` returns exactly `I'm going.` (byte-exact).
3. `WordLookupService::lookup('I', 'en')` still resolves the `i` row, and the displayed span for the full token stays clickable — no regression to the §10 word loop.
4. Step-6 export SRT (en+fa, via `ExportService::GenerateDualLanguageSrt`) contains no `don ' t` / `I ' m` / `" word "` token sequences for the whole real episode.
5. Player timeline on the real episode shows `I don't know` (glued) as `text_a` for that line, asserted through `PlayerTimelineService`/`PlayerViewer`.

**Slice** — `app/Models/CanonicalDialogue.php` only: add `'` and `"` to both `$noSpaceBefore` and `$noSpaceAfter` inside `mergeAtomsIntoString()` (render as glued punctuation). No schema/migration, no data rebuild (atoms are already stored separately), no changes to Atomizer/CueAligner/CanonicalBuilder. Add one real-fixture test (bundled `en.srt` through the real chain) asserting criteria 1, 4, 5.
