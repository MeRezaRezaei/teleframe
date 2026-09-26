# Subagent report `ses_f32b8f7e6ffeZArNPNYm0OyGLs`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: Extractor run #39 next goal (@general subagent)
- started: 2026-09-23T07:59:39Z
- messages: 28
- tokens in/out/reasoning: 413481/42325/5653

---

**RUN #39 — GOAL EXTRACTOR → OVERRIDE (Goal 37): The dual-language pairing on real files pairs the WRONG translation with every English line.**

**(a) Defect class** — *Data/algorithm correctness*: the bilingual correspondence uses flat `global_dialogue_index` keying, which silently mispairs translations on any non-mirror episode — exactly the "multiple imperfect subtitle files" case the spec is built for (`docs/verbatim.md` §1, `:229`). Verified on the app's own bundled Wednesday `en.srt`/`fa.srt` fixtures.

**(b) Where** — `app/Services/Pipeline/ExportService.php:61-81` (both language maps `keyBy('global_dialogue_index')`), `:126-127` (`$langBMap->get($globalIndex)``); the player's dual-language slot uses the identical join: `app/Services/Player/PlayerTimelineService.php:96-98` and `:240-244` ("the exact lexical join the export performs"). Caretaker surface: the L2 events that drive pairing include the reference truth's 63 `sound_event` + 20 `singing` dialogues (`app/Services/Core/TimingOffsetAnalyzer.php:65-108`, `:94-101`, with `CanonicalBuilder`/`L1TruthService` authoring them), so the en truth indexes are padded with non-spoken rows the fa truth does not mirror.

**(c) Spec-says vs really-happens** — Spec promises the product is "playback with time-synced bilingual text" (`verbatim.md:229`) and defines the join as "per L2 event find both languages' L1 dialogues `keyBy(global_dialogue_index)`" (`verbatim.md:148`). Really-happens (dumped from a live real-fixture run): the en event **"I want names."** (index 13) is exported/pair-displayed with **"همین الان"** (its correct translation is "اسمشون رو بهم بگو" — fa index 9); **"You okay?"** pairs with **"هی، دالتون، ببین"** (correct: "حالت خوبه؟"); **"Not in a good way."** pairs with **"اسمش از لالایی مورد علاقه من انتخاب شده"** (correct: "اونم نه از نوع خوبش"). 864 timing events; en truth = 881 rows (798 dialogue / 63 sound_event / 20 singing) vs fa truth = 754. Every line after the first sound cue is shifted; the app's core deliverable (exported SRT + player text) is semantically garbage on the motivating real data.

**(d) Failing-first test shape** — a real-run test modeled on `tests/Feature/Pipeline/RealRunExportTimebaseTest.php`: upload the bundled `tests/Feature/en.srt` **and** `tests/Feature/fa.srt` (Step 1), build both L1 truths (Step 2), create master + `analyzeEpisode(...,'en')`, `GenerateDualLanguageSrt($master,'en','fa')`, then assert the fa slot under "I want names." == "اسمشون رو بهم بگو" and under "You okay?" == "حالت خوبه؟". **It fails today** (dump-proven).

**(e) Success criteria** — on the real fixtures at least 3 known en lines pair with their actual fa translation (assert exact fa strings); no `[fa not found]` explosion for genuinely-present lines; mirror-file episodes (existing export/player pairing tests) keep the current behavior — the join must fall back to index pairing when overlap resolution yields nothing, so `RealRunExportTimebaseTest`, bilingual/word-lookup and wizard-gate tests stay green. Suggested fix direction: resolve the B-slot by time-window overlap (B cue's interval overlapping the A event's master-time window), index-keying only as the mirror fallback.

**Verified via ≥2 independent angles:** (1) direct full-chain export dump tied three en lines to provably-wrong fa texts; (2) truth- and event-composition stats (sound/singing rows consuming indexes, event count 864 incl. sound_event) explaining why the shift is structural, not one-off; (3) both consumers (ExportService and PlayerTimelineService) share the same wrong join.

**Falsified this run** (why not these): phantom `missing_content` gaps for sound-only cues → 0 gaps on a complete reference file (sound cues self-align via empty==empty hash); non-reference-language file as Step-5 timing → hard explicit error, not silent desync (`ApplicationLayerService.php:66`); 3rd-language pair full-chain export → correct real bytes, no placeholders; real-chain SRS add→due→grade → works end-to-end.
