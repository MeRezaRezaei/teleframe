# Subagent report `ses_f335834b4ffe3QicQT3Kwc8pH2`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: Extract confirm run 30 (@general subagent)
- started: 2026-09-23T05:05:43Z
- messages: 26
- tokens in/out/reasoning: 130702/20354/0

---

**GOAL 28 — Real-word lookup/learn surface: Word fallback for the plain-word dead-end (lookup → vocab/SRS → grammar on real bilingual lines)**

VERBATIM SLICE: §10 "word-level lookup (`meaningful_units`, annotations) … user vocabulary + spaced-repetition SRS (`user_vocabularies` → `srs_entries`) … grammar tagging".

OBJECTIVE: On the full real chain (real en+fa uploads → real L1 → real analyze → real track; probe-verified 214/1205), clicking the displayed `'Hello'`/`'سلام'` returns null — `WordLookupService::lookup` (`WordLookupService.php:21-37`) queries ONLY `meaningful_units`, despite real lowercased Word rows + Goal-13 sentence anchors existing (`AtomizerService.php:149-164`; `VocabService.php:11-13` Word learnable). Blade gates the "+افزودن به واژهنامه" (`blade:321`) and grammar panel (`blade:329`, `PlayerViewer.php:987` unit-only) on lookupResult → plain-word learning loop dead-ends on real data; unit/uppercase fixtures mask every lookup test.

SUCCESS CRITERIA:
- Proof-first E2E (extends `RealRunBilingualTimelineTest` shape, ZERO fixtures): real en+fa → `lookupWord('Hello','en')` resolves the real `en/hello` Word (fails today: null); fa `'سلام'` resolves `fa/سلام`; display-diacritic fa core (`تَرم`) resolves core `ترم` via `normalizeForLanguage`+lowercase, not just `mb_strtolower`.
- `addToVocab` after a real-word click persists `user_vocabularies` Word learnable + `srs_entries` `new` with the Goal-13 sentence_id; duplicate no-throw.
- Grammar after a real-word lookup resolves sentence via the Word morph → `addGrammarTag` persists pivot; line badge renders.
- Unmapped word → graceful null preserved; unit path (meaningful_units) unchanged; suite stays 214/1205 GREEN; Pint clean.

WHY THIS ONE NEXT: sole remaining real-data dead-end (Surface A/B/C share one root seam; D verified consistent).
