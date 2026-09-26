# Subagent report `ses_f30b5619effeoF631E2u1CDXlr`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f30ba4521ffeoSDEzPAo3msoJK`
- title: e49-source-b read-only audit (@explore subagent)
- started: 2026-09-23T17:22:49Z
- messages: 18
- tokens in/out/reasoning: 129628/12803/0

---

All tasks audited. Evidence below (all paths relative to repo root).

## FINAL MESSAGE

**(a) Drift stub — VERDICT: resolved (no-op gone), but `calculateAndStoreDrift` has ZERO runtime callers**
- `SubtitlePresetService.php:189-238` computes real `time_factor`/`offset_ms` (211-224), not `return true`. Real math also in `calculateAndStoreFromTimestamps` (128-166) and `calculateAndStoreOffset` (70-104).
- Callers (rg over app/): `createPresetForEpisode` → `PlayerViewer.php:382,592`; `calculateAndStoreFromTimestamps` → `PlayerViewer.php:528` (submitCalibration 470-553); `calculateAndStoreOffset` → **none** (only def :70 + docs/verbatim.md:162); `calculateAndStoreDrift` → **none** (only tests: ExportServiceCalibratedPresetTest.php:187, SubtitlePresetServiceV2Test.php:126,162,172,232,256). Docs still claim "stub return true" (verbatim.md:228) — stale. clearCalibration (PlayerViewer.php:635-644) is UI-state only.

**(b) A-band pairing — VERDICT: live defect. YES, an A-band + real-B pair passes BOTH gates; NO test covers it**
- Player gate `PlayerTimelineService.php:313-317`: `$match && $match->dialogue_type === $dialogue->dialogue_type && !(self::isPureBandText($bText) && !self::isPureBandText($aText))` — rejects only `bandB && !bandA`.
- Export gate `ExportService.php:140-148`: `if (! $sameType || ($bandB && ! $bandA)) $dialogueB = null;` — same asymmetry. Balanced bands stay `dialogue` type: default `'dialogue'` (CanonicalBuilder.php:53), `sound_event` only via dictionary sound atom (108-117), only *unbalanced* fragments downgrade (179-182); enum `['dialogue','singing','sound_event']` (migration 2025_10_31_140723_llp_tables.php:165). Tests only ban the B-side: RealRunSoundDialogueHonestyTest.php:138-142, 180-185; no A-direction or `[jauntily`+B pairing test (rg tests: only en.srt fixture rows).

**(c) lookahead/clickable — no lookahead (rg: 0 hits). No band gate on clickability**
- Blade renders every token as a button: text_a → `selectL1Word` (player-viewer.blade.php:185-193), text_b → `lookupWord` (236-243). Methods: lookupWord:657, addToVocab:675, selectL1Word:715, submitUnit:826, loadLookupGrammar:1187, translationForLine:1376, requestTranslation:307. A band's words are clickable; Word has no `explanation` column (migration :121-127), so lookup yields an explanation-less Word.

**(d) SRS review — VERDICT: no-nit for real rows, one learner gap**
- Card = word+lang+interval+grades only (vocab-review.blade.php:17-55); text from `normalized_text` (SrsService.php:151-158; Word at VocabService.php:223-228); explanation always null for Word (:235-238). Not blank/broken; but no sentence context or definition ever rendered. Grading uses real SRS ids (VocabReview.php:67-76 → SrsService.php:69-112). Route `GET vocab` (routes/web.php:44). Tests: VocabReviewTest.php, SrsServiceTest.php.

**(e) Export edges**
- (i) `formatAsSrt` separator is `\r\n\r\n` (SrtExporter.php:26,43-46); a single `\n` is safe, but a trailing/consecutive `[LB]` in A (CanonicalDialogue.php:196-203) + `"\n"` concat (ExportService.php:170) yields `\n\n` inside a cue → blank-line cue truncation hazard (unverified in real data).
- (ii) Gap markers replace only missing slots (resolveMissingText 245-252); time transform touches only cue edges (164-169) — no wrong-time/wrong-marker path found.
- (iii) Step-6 mount deterministic: `orderBy('language')` → [0],[1] (Step6Export.php:48-57).

**(6)** Exact markers confirmed: `[سانسور]`, `[censored]`, `[{$language} not found]` (ExportService.php:245-252).
